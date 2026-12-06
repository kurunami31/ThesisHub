<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProposalStatus;
use App\Enums\SimilarityVerdict;
use App\Exceptions\InvalidProposalTransitionException;
use App\Exceptions\ProposalBlockedException;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProposalResource;
use App\Models\Proposal;
use App\Repositories\Contracts\ProposalRepositoryInterface;
use App\Services\Proposals\ProposalStateMachine;
use App\Services\Similarity\SimilarityEngine;
use App\Support\TextNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * API mirror of the web proposal controller.
 *
 * The same state machine and duplicate guard run here, so a mobile client
 * or an integration test gets identical behaviour. The only difference is
 * the response format (JSON + correct status codes) instead of redirects.
 */
class ProposalController extends Controller
{
    public function __construct(
        private readonly ProposalRepositoryInterface $proposals,
        private readonly ProposalStateMachine $state,
        private readonly SimilarityEngine $engine,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Proposal::class);

        $filters = [
            'status' => $request->string('status')->toString() ?: null,
            'search' => $request->string('search')->toString() ?: null,
            'specialization_id' => $request->integer('specialization_id') ?: null,
            'term_id' => $request->integer('term_id') ?: null,
        ];

        $perPage = min((int) $request->get('per_page', 15), 50);

        $paginator = $this->proposals->paginateForChair($filters, $perPage);

        return response()->json([
            'data' => ProposalResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Proposal $proposal): JsonResponse
    {
        Gate::authorize('view', $proposal);

        $proposal->load([
            'group.leader.user',
            'group.program',
            'group.adviser.user',
            'specialization',
            'decidedBy',
            'matches.matchedProposal.group.academicTerm',
        ]);

        return response()->json(['data' => new ProposalResource($proposal)]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Proposal::class);

        $data = $request->validate([
            'group_id' => ['required', 'integer', 'exists:capstone_groups,id'],
            'title' => ['required', 'string', 'min:10', 'max:255'],
            'abstract' => ['required', 'string', 'min:150', 'max:5000'],
            'specialization_id' => ['required', 'integer', 'exists:specializations,id'],
        ]);

        $proposal = Proposal::create([
            'group_id' => $data['group_id'],
            'specialization_id' => $data['specialization_id'],
            'title' => $data['title'],
            'abstract' => $data['abstract'],
            'normalized_title' => app(TextNormalizer::class)->normalize($data['title']),
            'status' => ProposalStatus::Draft,
            'version' => 1,
        ]);

        $this->proposals->replaceTokens($proposal->id, app(TextNormalizer::class)->tokenize($data['title']));

        return response()->json(
            ['data' => new ProposalResource($proposal)],
            201,
        );
    }

    public function update(Request $request, Proposal $proposal): JsonResponse
    {
        Gate::authorize('update', $proposal);

        $data = $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:255'],
            'abstract' => ['required', 'string', 'min:150', 'max:5000'],
            'specialization_id' => ['required', 'integer', 'exists:specializations,id'],
        ]);

        $proposal->fill([
            'specialization_id' => $data['specialization_id'],
            'title' => $data['title'],
            'abstract' => $data['abstract'],
            'normalized_title' => app(TextNormalizer::class)->normalize($data['title']),
        ]);
        $proposal->save();

        $this->proposals->replaceTokens($proposal->id, app(TextNormalizer::class)->tokenize($data['title']));

        return response()->json(['data' => new ProposalResource($proposal->refresh())]);
    }

    /**
     * Remove an untouched draft.
     *
     * Child proposals point at this row with ON DELETE RESTRICT, so they are
     * detached first instead of letting the database refuse the delete. Every
     * other relation (tokens, matches, comments, attachments) cascades.
     */
    public function destroy(Proposal $proposal): Response
    {
        Gate::authorize('delete', $proposal);

        DB::transaction(function () use ($proposal): void {
            $proposal->children()->update(['parent_id' => null]);
            $proposal->delete();
        });

        return response()->noContent();
    }

    public function submit(Request $request, Proposal $proposal): JsonResponse
    {
        Gate::authorize('submit', $proposal);

        try {
            $this->state->transition($proposal, ProposalStatus::Submitted, $request->user());
        } catch (ProposalBlockedException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'verdict' => 'blocked',
                'highest' => $exception->highest,
                'matches' => $exception->matches,
            ], 409);
        } catch (InvalidProposalTransitionException|\DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json(['data' => new ProposalResource($proposal->refresh())]);
    }

    public function preview(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Proposal::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'min:8', 'max:255'],
            'exclude_proposal_id' => ['nullable', 'integer', 'exists:proposals,id'],
        ]);

        $matches = $this->engine->previewAgainstArchive(
            $data['title'],
            null,
            null,
            $data['exclude_proposal_id'] ?? null,
        );

        $highest = $matches[0]['score'] ?? 0.0;

        return response()->json([
            'verdict' => SimilarityVerdict::fromScore($highest)->value,
            'highest' => round($highest, 4),
            'matches' => array_map(fn (array $match) => [
                'title' => $match['proposal']->title,
                'score' => $match['score'],
                'meta' => trim(sprintf(
                    '%s · %s',
                    $match['proposal']->created_at?->format('Y') ?? 'Undated',
                    $match['proposal']->status->label(),
                )),
            ], $matches),
        ]);
    }
}
