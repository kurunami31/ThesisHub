<?php

namespace App\Http\Controllers\Adviser;

use App\Enums\ProposalStatus;
use App\Exceptions\InvalidProposalTransitionException;
use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Services\Proposals\ProposalStateMachine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The adviser's read-only view of a proposal, plus the one action an adviser
 * may take: opening it for review.
 *
 * Decisions live on the chair controller on purpose. An adviser who could
 * approve would collapse the two-person check the department relies on.
 */
class ProposalController extends Controller
{
    public function __construct(
        private readonly ProposalStateMachine $state,
    ) {}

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
            'matches.matchedProposal',
        ]);

        return view('adviser.proposals.show', [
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
}
