<?php

namespace App\Observers;

use App\Models\ProposalComment;
use App\Models\User;
use App\Notifications\ProposalCommentPosted;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

/**
 * Logs comments and fires notifications.
 */
class ProposalCommentObserver
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function created(ProposalComment $comment): void
    {
        $this->audit->record(
            action: 'proposal.comment_created',
            entityType: 'proposal_comment',
            entityId: $comment->id,
            new: [
                'proposal_id' => $comment->proposal_id,
                'user_id' => $comment->user_id,
                'parent_id' => $comment->parent_id,
                'is_private' => $comment->is_private,
            ],
        );

        $this->notifyComment($comment);
    }

    public function updated(ProposalComment $comment): void
    {
        if ($comment->wasChanged('body')) {
            $this->audit->record(
                action: 'proposal.comment_edited',
                entityType: 'proposal_comment',
                entityId: $comment->id,
                old: ['body' => $comment->getRawOriginal('body')],
                new: ['body' => $comment->body, 'edited_at' => $comment->edited_at?->toDateTimeString()],
            );
        }
    }

    public function deleted(ProposalComment $comment): void
    {
        $this->audit->record(
            action: 'proposal.comment_deleted',
            entityType: 'proposal_comment',
            entityId: $comment->id,
            old: [
                'proposal_id' => $comment->proposal_id,
                'user_id' => $comment->user_id,
                'body' => $comment->body,
            ],
        );
    }

    private function notifyComment(ProposalComment $comment): void
    {
        $comment->loadMissing('proposal.group.leader.user', 'proposal.group.adviser.user');
        $proposal = $comment->proposal;

        if (! $proposal || ! $proposal->group) {
            return;
        }

        $actor = Auth::user();
        $actorName = $actor?->name ?? 'System';

        $recipients = [];

        // Student (group leader)
        if ($proposal->group->leader && $proposal->group->leader->user) {
            $recipients[] = $proposal->group->leader->user;
        }

        // Assigned adviser
        if ($proposal->group->adviser && $proposal->group->adviser->user) {
            $recipients[] = $proposal->group->adviser->user;
        }

        // Chair(s)
        $chairs = User::where('role', 'chair')->where('is_active', true)->get();
        foreach ($chairs as $chair) {
            $recipients[] = $chair;
        }

        // Other commenters in the thread (excluding author)
        $threadUsers = ProposalComment::where('proposal_id', $proposal->id)
            ->where('user_id', '!=', $comment->user_id)
            ->distinct('user_id')
            ->pluck('user_id');

        foreach ($threadUsers as $userId) {
            $user = User::find($userId);
            if ($user && ! in_array($user, $recipients)) {
                $recipients[] = $user;
            }
        }

        Notification::send($recipients, new ProposalCommentPosted(
            proposal: $proposal,
            comment: $comment,
            actorName: $actorName,
        ));
    }
}
