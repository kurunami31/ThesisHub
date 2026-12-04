<?php

namespace App\Notifications;

use App\Models\CapstoneGroup;
use App\Models\Proposal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ProposalAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public CapstoneGroup $group,
        public Proposal $proposal,
        public string $adviserName,
        public string $actorName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        if ($notifiable->isStudent()) {
            return [
                'title' => 'Adviser assigned',
                'body' => sprintf('<strong>%s</strong> has been assigned as your group\'s adviser.', $this->adviserName),
                'proposal_id' => $this->proposal->id,
                'group_id' => $this->group->id,
                'url' => route('student.proposal.show'),
            ];
        }

        if ($notifiable->isAdviser()) {
            return [
                'title' => 'New advisee group',
                'body' => sprintf('You have been assigned to <strong>%s</strong> (%s).', $this->group->code, $this->proposal->title),
                'proposal_id' => $this->proposal->id,
                'group_id' => $this->group->id,
                'url' => route('adviser.proposals.show', $this->proposal),
            ];
        }

        return [
            'title' => 'Adviser assigned',
            'body' => sprintf('%s assigned %s to %s.', $this->actorName, $this->group->code, $this->adviserName),
            'proposal_id' => $this->proposal->id,
            'group_id' => $this->group->id,
            'url' => route('chair.proposals.show', $this->proposal),
        ];
    }
}
