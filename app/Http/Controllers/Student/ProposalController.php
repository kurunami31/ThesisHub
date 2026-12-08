<?php

namespace App\Http\Controllers\Student;

use App\Enums\ProposalStatus;
use App\Enums\SimilarityVerdict;
use App\Exceptions\InvalidProposalTransitionException;
use App\Exceptions\ProposalBlockedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreProposalRequest;
use App\Http\Requests\Student\UpdateProposalRequest;
use App\Models\AcademicTerm;
use App\Models\CapstoneGroup;
use App\Models\Proposal;
use App\Models\Specialization;
use App\Repositories\Contracts\ProposalRepositoryInterface;
use App\Services\Proposals\ProposalDraftService;
use App\Services\Proposals\ProposalStateMachine;
use App\Services\Similarity\SimilarityEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The student's single working document.
 *
 * A student leads one group per term, and a group has one current proposal, so
 * this controller never needs an id in the URL for show/store/submit. The
 * proposal id appears only on update, where it is still authorized by policy.
 */
class ProposalController extends Controller
{
    public function __construct(
        private readonly ProposalDraftService $drafts,
        private readonly ProposalStateMachine $state,
        private readonly SimilarityEngine $engine,
        private readonly ProposalRepositoryInterface $proposals,
    ) {}

    public function show(Request $request): View
    {
        $group = $this->currentGroup($request);
        $proposal = $group?->latestProposal;

        // Mirror submit(): a missing term does not block a submission, but a
        // configured window that has not opened (or has closed) does.
        $term = $group?->academicTerm;

        return view('student.proposal', [
            'group' => $group,
            'proposal' => $proposal,
            'submissionOpen' => $term === null || $term->isSubmissionOpen(),
            'submissionReason' => $term?->submissionWindowReason(),
            'specializations' => Specialization::orderBy('name')->get(),
            'matches' => $proposal === null
                ? collect()
                : $this->proposals->matchesFor($proposal->id),
        ]);
    }

    public function store(StoreProposalRequest $request): RedirectResponse
    {
        $group = $this->currentGroup($request);

        if ($group === null) {
            abort(403, 'You are not leading a group in the active term.');
        }

        if ($group->latestProposal()->exists()) {
            return redirect()
                ->route('student.proposal.show')
                ->with('status', 'Your group already has a proposal. Edit it instead of creating a second one.');
        }

        $this->drafts->create($group, $request->validated());

        return redirect()
            ->route('student.proposal.show')
            ->with('status', 'Draft saved. Nothing is visible to the chair until you submit it.');
    }

    public function update(UpdateProposalRequest $request, Proposal $proposal): RedirectResponse
    {
        $this->drafts->update($proposal, $request->validated());

        return redirect()
            ->route('student.proposal.show')
            ->with('status', 'Changes saved.');
    }

    public function submit(Request $request, Proposal $proposal): RedirectResponse
    {
        Gate::authorize('submit', $proposal);

        // Check submission window
        $term = $proposal->group?->academicTerm;
        if ($term && ! $term->isSubmissionOpen()) {
            $reason = $term->submissionWindowReason() ?? 'Submissions are not open for this term.';

            return back()->withErrors(['submit' => $reason]);
        }

        try {
            $this->state->transition($proposal, ProposalStatus::Submitted, $request->user());
        } catch (ProposalBlockedException $exception) {
            return back()->withErrors(['title' => $exception->getMessage()]);
        } catch (InvalidProposalTransitionException|\DomainException $exception) {
            return back()->withErrors(['title' => $exception->getMessage()]);
        }

        return redirect()
            ->route('student.proposal.show')
            ->with('status', 'Submitted. The chair can now see it in the review queue.');
    }

    /**
     * Live duplicate check used by the editor's debounced script.
     *
     * This is a convenience, not the gate. The server re-runs the same check
     * on submit, so a client that skips this request gains nothing.
     */
    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $ownProposal = $this->currentGroup($request)?->latestProposal;

        $matches = $this->engine->previewAgainstArchive(
            $data['title'],
            null,
            null,
            $ownProposal?->id,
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

    private function currentGroup(Request $request): ?CapstoneGroup
    {
        $profile = $request->user()->studentProfile;
        $term = AcademicTerm::active()->first();

        if ($profile === null || $term === null) {
            return null;
        }

        return CapstoneGroup::query()
            ->with(['adviser.user', 'latestProposal.specialization'])
            ->where('academic_term_id', $term->id)
            ->where('leader_student_id', $profile->id)
            ->first();
    }
}
