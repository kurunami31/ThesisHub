<?php

namespace App\Services\Proposals;

use App\Enums\ProposalStatus;
use App\Enums\Role;
use App\Enums\SimilarityVerdict;
use App\Exceptions\InvalidProposalTransitionException;
use App\Exceptions\ProposalBlockedException;
use App\Models\Proposal;
use App\Models\User;
use App\Services\External\OpenAlexClient;
use App\Services\Similarity\SimilarityEngine;
use Illuminate\Support\Facades\DB;

/**
 * The proposal lifecycle, in one place.
 *
 * Every status change in the application goes through transition(). That is
 * deliberate: a controller that sets `status = 'approved'` directly is how
 * systems end up with approved proposals that were never reviewed.
 *
 * The database trigger trg_proposals_status_guard enforces the same graph. The
 * duplication is intentional — this class produces good error messages and
 * side effects; the trigger makes the rule true for statements that never call
 * this class at all.
 */
final class ProposalStateMachine
{
    public function __construct(
        private readonly SimilarityEngine $similarity,
        private readonly OpenAlexClient $openalex,
    ) {}

    /**
     * Move a proposal to a new status, applying the side effects that status
     * implies.
     *
     * @throws InvalidProposalTransitionException
     * @throws ProposalBlockedException
     */
    public function transition(
        Proposal $proposal,
        ProposalStatus $target,
        User $actor,
        ?string $notes = null,
    ): Proposal {
        $from = $proposal->status;

        if (! $from->canTransitionTo($target)) {
            throw new InvalidProposalTransitionException($from, $target);
        }

        $this->authorize($from, $target, $actor);

        // Submission is the only transition that can be refused on content.
        // Checking it here means the block rule applies to the web form, the
        // API, and any future command, without three copies of the logic.
        if ($target === ProposalStatus::Submitted) {
            $this->guardAgainstDuplicates($proposal);
        }

        return DB::transaction(function () use ($proposal, $from, $target, $actor, $notes) {
            $proposal->status = $target;

            match ($target) {
                ProposalStatus::Submitted => $this->markSubmitted($proposal, $from),
                ProposalStatus::Approved,
                ProposalStatus::Rejected => $this->markDecided($proposal, $actor, $notes),
                ProposalStatus::Revision => $this->markReturned($proposal, $actor, $notes),
                ProposalStatus::UnderReview => $proposal->decided_at = null,
                default => null,
            };

            $proposal->save();

            return $proposal->refresh();
        });
    }

    /**
     * Students submit their own group's work; the chair may submit on their
     * behalf when a group cannot reach the system. Advisers never submit.
     */
    private function authorize(ProposalStatus $from, ProposalStatus $target, User $actor): void
    {
        $isSubmission = $target === ProposalStatus::Submitted;

        if ($isSubmission) {
            $allowed = $actor->role === Role::Student || $actor->role === Role::Chair;

            if (! $allowed) {
                throw new \DomainException('Only the group or the chair may submit a proposal.');
            }

            return;
        }

        if ($target === ProposalStatus::UnderReview) {
            if (! $actor->role->canReviewProposals()) {
                throw new \DomainException('Only an adviser or the chair may start a review.');
            }

            return;
        }

        // Approved, rejected, returned for revision: chair only. An adviser
        // recommends; the chair decides. That separation is what makes the
        // decision defensible when a student appeals it.
        if ($actor->role !== Role::Chair) {
            throw new \DomainException('Only the department chair may decide a proposal.');
        }
    }

    private function guardAgainstDuplicates(Proposal $proposal): void
    {
        $result = $this->similarity->checkAgainstArchive($proposal);

        $proposal->similarity_score = $result['highest'];

        // Enrich with OpenAlex — non-blocking, best-effort.
        try {
            $openalex = $this->openalex->searchByTitle($proposal->title);
            if ($openalex !== []) {
                $proposal->external_enrichment = [
                    'openalex' => [
                        'queried_at' => now()->toISOString(),
                        'works' => $openalex,
                    ],
                ];
            }
        } catch (\Throwable) {
            // Swallowed intentionally — enrichment must never block submission.
        }

        if ($result['verdict'] === SimilarityVerdict::Block) {
            // Persist the score even though the transition is refused: the
            // chair needs to see why it was blocked, and the student needs a
            // number to argue with.
            $proposal->save();

            throw new ProposalBlockedException(
                $proposal,
                $result['matches'],
                $result['highest'],
            );
        }
    }

    private function markSubmitted(Proposal $proposal, ProposalStatus $from): void
    {
        $proposal->submitted_at = now();
        $proposal->decided_at = null;
        $proposal->decided_by = null;

        // Resubmission after a revision increments the version on the same
        // row. The chair sees "version 2" and the audit log holds what the
        // status was before, so the change is still attributable even though
        // the previous text is not kept as a second row.
        if ($from === ProposalStatus::Revision) {
            $proposal->version = $proposal->version + 1;
        }
    }

    private function markDecided(Proposal $proposal, User $actor, ?string $notes): void
    {
        $proposal->decided_at = now();
        $proposal->decided_by = $actor->id;
        $proposal->decision_notes = $notes;
    }

    private function markReturned(Proposal $proposal, User $actor, ?string $notes): void
    {
        $proposal->decided_at = now();
        $proposal->decided_by = $actor->id;
        $proposal->decision_notes = $notes;
    }
}
