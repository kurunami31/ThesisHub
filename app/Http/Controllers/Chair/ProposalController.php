<?php

namespace App\Http\Controllers\Chair;

use App\Enums\ProposalStatus;
use App\Exceptions\InvalidProposalTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Chair\DecideProposalRequest;
use App\Models\AcademicTerm;
use App\Models\Proposal;
use App\Models\Specialization;
use App\Repositories\Contracts\ProposalRepositoryInterface;
use App\Services\Proposals\ProposalStateMachine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProposalController extends Controller
{
    public function __construct(
        private readonly ProposalRepositoryInterface $proposals,
        private readonly ProposalStateMachine $state,
    ) {}

    public function index(Request $request): View
    {
        $term = AcademicTerm::active()->first();

        $filters = [
            'status' => $request->string('status')->toString() ?: null,
            'search' => $request->string('search')->toString() ?: null,
            'specialization_id' => $request->integer('specialization_id') ?: null,
            'term_id' => $request->integer('term_id') ?: $term?->id,
        ];

        return view('chair.proposals.index', [
            'proposals' => $this->proposals->paginateForChair($filters, 12),
            'filters' => $filters,
            'term' => $term,
            'specializations' => Specialization::orderBy('name')->get(),
            'counts' => $this->statusCounts($filters['term_id']),
            'total' => array_sum($this->statusCounts($filters['term_id'])),
        ]);
    }

    public function show(Proposal $proposal): View
    {
        Gate::authorize('view', $proposal);

        $proposal->load([
            'group.academicTerm',
            'group.leader.user',
            'group.program',
            'group.adviser.user',
            'specialization',
            'decidedBy',
            'matches.matchedProposal.group.academicTerm',
        ]);

        return view('chair.proposals.show', [
            'proposal' => $proposal,
        ]);
    }

    public function startReview(Request $request, Proposal $proposal): RedirectResponse
    {
        Gate::authorize('review', $proposal);

        try {
            $this->state->transition($proposal, ProposalStatus::UnderReview, $request->user());
        } catch (InvalidProposalTransitionException|\DomainException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        return back()->with('status', 'Marked as under review.');
    }

    public function decide(DecideProposalRequest $request, Proposal $proposal): RedirectResponse
    {
        $target = ProposalStatus::from($request->validated('decision'));

        try {
            $this->state->transition(
                $proposal,
                $target,
                $request->user(),
                $request->validated('notes'),
            );
        } catch (InvalidProposalTransitionException|\DomainException $exception) {
            return back()->withErrors(['decision' => $exception->getMessage()]);
        }

        return redirect()
            ->route('chair.proposals.show', $proposal)
            ->with('status', "Decision recorded: {$target->label()}.");
    }

    /**
     * @return array<string, int>
     */
    private function statusCounts(?int $termId): array
    {
        return Proposal::query()
            ->when($termId !== null, fn ($query) => $query->forTerm($termId))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}
