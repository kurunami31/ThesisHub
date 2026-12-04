<?php

namespace App\Notifications;

use App\Models\Proposal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class RevisionRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Proposal $proposal,
        public string $notes,
        public string $actorName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $isStudent = $notifiable->isStudent();
        $isOwner = $isStudent && $this->proposal->group->leader_student_id === $notifiable->studentProfile?->id;
        $isAssignedAdviser = $notifiable->isAdviser() && $notifiable->facultyProfile?->capstoneGroups()->where('id', $this->proposal->group_id)->exists();

        $url = null;
        if ($isStudent && $isOwner) {
            $url = route('student.proposal.show');
        } elseif (($notifiable->isAdviser() && $isAssignedAdviser) || $notifiable->isChair() || $notifiable->isAdmin()) {
            $url = route('chair.proposals.show', $this->proposal);
        } elseif ($notifiable->isAdviser()) {
            $url = route('adviser.proposals.show', $this->proposal);
        }

        return [
            'title' => 'Revision requested',
            'body' => sprintf('<strong>%s</strong> requested revisions: %s', $this->actorName, $this->notes),
            'proposal_id' => $this->proposal->id,
            'proposal_title' => $this->proposal->title,
            'url' => $url,
        ];
    }
}
