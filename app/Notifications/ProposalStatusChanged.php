<?php

namespace App\Notifications;

use App\Models\Proposal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ProposalStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Proposal $proposal,
        public string $oldStatus,
        public string $newStatus,
        public ?string $actorName = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $statusLabels = [
            'draft' => 'Draft',
            'submitted' => 'Submitted',
            'under_review' => 'Under review',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'revision' => 'Returned for revision',
        ];

        $isStudent = $notifiable->isStudent();
        $isOwner = $notifiable->isStudent() && $this->proposal->group->leader_student_id === $notifiable->studentProfile?->id;

        return [
            'title' => 'Proposal status updated',
            'body' => sprintf(
                '%s changed your proposal status from <strong>%s</strong> to <strong>%s</strong>.',
                $this->actorName ?? 'A reviewer',
                $statusLabels[$this->oldStatus] ?? $this->oldStatus,
                $statusLabels[$this->newStatus] ?? $this->newStatus,
            ),
            'proposal_id' => $this->proposal->id,
            'proposal_title' => $this->proposal->title,
            'url' => $isStudent && $isOwner
                ? route('student.proposal.show')
                : (($notifiable->isAdviser() || $notifiable->isChair() || $notifiable->isAdmin())
                    ? route('chair.proposals.show', $this->proposal)
                    : null),
        ];
    }
}
