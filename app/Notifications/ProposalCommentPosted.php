<?php

namespace App\Notifications;

use App\Models\Proposal;
use App\Models\ProposalComment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ProposalCommentPosted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Proposal $proposal,
        public ProposalComment $comment,
        public string $actorName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $isPrivate = $this->comment->is_private;
        $isReply = $this->comment->parent_id !== null;

        $body = $isReply
            ? sprintf('%s replied to a comment on <strong>%s</strong>.', $this->actorName, $this->proposal->title)
            : sprintf('%s commented on <strong>%s</strong>.', $this->actorName, $this->proposal->title);

        if ($isPrivate) {
            $body .= ' <span class="badge warn">Private note</span>';
        }

        $isStudent = $notifiable->isStudent();
        $isOwner = $isStudent && $this->proposal->group->leader_student_id === $notifiable->studentProfile?->id;
        $isAssignedAdviser = $notifiable->isAdviser() && $notifiable->facultyProfile?->capstoneGroups()->where('id', $this->proposal->group_id)->exists();

        $url = null;
        if ($isStudent && $isOwner && ! $isPrivate) {
            $url = route('student.proposal.show');
        } elseif (($notifiable->isAdviser() && $isAssignedAdviser) || $notifiable->isChair() || $notifiable->isAdmin()) {
            $url = route('chair.proposals.show', $this->proposal);
        } elseif ($notifiable->isAdviser()) {
            $url = route('adviser.proposals.show', $this->proposal);
        }

        return [
            'title' => $isReply ? 'New reply on your proposal' : 'New comment on your proposal',
            'body' => $body,
            'proposal_id' => $this->proposal->id,
            'proposal_title' => $this->proposal->title,
            'comment_id' => $this->comment->id,
            'is_private' => $isPrivate,
            'url' => $url,
        ];
    }
}
