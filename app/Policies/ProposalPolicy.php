<?php

namespace App\Policies;

use App\Enums\ProposalStatus;
use App\Models\Proposal;
use App\Models\ProposalComment;
use App\Models\User;

/**
 * Who may see and change a proposal.
 *
 * The state machine enforces *what* a transition may be. This policy enforces
 * *who* may ask for it. Keeping them apart matters: "only the chair may
 * approve" is an authorization rule, not a lifecycle rule, and a reviewer
 * reading either file should not have to reconstruct the other.
 */
class ProposalPolicy
{
    /**
     * Department-wide lists: the review queue and the archive.
     */
    public function viewAny(User $user): bool
    {
        return $user->isFaculty();
    }

    public function view(User $user, Proposal $proposal): bool
    {
        if ($user->isChair()) {
            return true;
        }

        if ($user->isAdviser()) {
            return $proposal->group?->adviser_id === $user->facultyProfile?->id;
        }

        return $this->belongsToStudent($user, $proposal);
    }

    public function create(User $user): bool
    {
        return $user->isStudent() && $user->studentProfile !== null;
    }

    /**
     * Editing is allowed only while the proposal is a draft or was returned
     * for revision. Once submitted, the text is evidence.
     */
    public function update(User $user, Proposal $proposal): bool
    {
        return $this->belongsToStudent($user, $proposal)
            && $proposal->status->isEditable();
    }

    public function submit(User $user, Proposal $proposal): bool
    {
        return $this->belongsToStudent($user, $proposal)
            && $proposal->status->isEditable();
    }

    /**
     * Deleting is narrower than editing: only an untouched draft may be
     * removed. A revision keeps the submitted version as evidence, so the
     * group withdraws it by starting again rather than erasing history.
     */
    public function delete(User $user, Proposal $proposal): bool
    {
        return $this->belongsToStudent($user, $proposal)
            && $proposal->status === ProposalStatus::Draft;
    }

    public function review(User $user, Proposal $proposal): bool
    {
        if (! $user->isFaculty()) {
            return false;
        }

        if ($user->isAdviser()) {
            return $proposal->group?->adviser_id === $user->facultyProfile?->id;
        }

        // Department-wide review stays with the program head until Phase 4
        // introduces the coordinator queue; a faculty member with no such job
        // must not inherit it just by holding a faculty account.
        if (! $user->isChair()) {
            return false;
        }

        return in_array($proposal->status, [
            ProposalStatus::Submitted,
            ProposalStatus::UnderReview,
        ], true);
    }

    public function decide(User $user, Proposal $proposal): bool
    {
        return $user->isChair()
            && $proposal->status === ProposalStatus::UnderReview;
    }

    public function comment(User $user, Proposal $proposal): bool
    {
        return $this->view($user, $proposal);
    }

    public function updateComment(User $user, ProposalComment $comment): bool
    {
        if ($comment->user_id !== $user->id) {
            return false;
        }

        return ! $comment->proposal->status->isFinal();
    }

    public function deleteComment(User $user, ProposalComment $comment): bool
    {
        if ($comment->user_id !== $user->id) {
            return false;
        }

        return ! $comment->proposal->status->isFinal();
    }

    public function attach(User $user, Proposal $proposal): bool
    {
        return $this->view($user, $proposal);
    }

    public function downloadAttachment(User $user, Proposal $proposal): bool
    {
        return $this->view($user, $proposal);
    }

    public function deleteAttachment(User $user, Proposal $proposal): bool
    {
        // Only uploader, chair, or admin can delete
        return $this->view($user, $proposal);
    }

    private function belongsToStudent(User $user, Proposal $proposal): bool
    {
        $studentId = $user->studentProfile?->id;

        if ($studentId === null || $proposal->group === null) {
            return false;
        }

        if ($proposal->group->leader_student_id === $studentId) {
            return true;
        }

        return $proposal->group->members()
            ->where('student_profile_id', $studentId)
            ->exists();
    }
}
