<?php

namespace App\Observers;

use App\Models\AdviserAssignment;
use App\Models\CapstoneGroup;
use App\Models\User;
use App\Notifications\ProposalAssigned;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

/**
 * Logs assignments and their reversals.
 *
 * adviser_assignments is already a history table, but it records the
 * assignment's own lifecycle, not who did it. This observer adds the actor and
 * the before/after adviser so the audit report can answer "who moved this
 * group, and from whom?" in one row.
 */
class AdviserAssignmentObserver
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function created(AdviserAssignment $assignment): void
    {
        $this->audit->record(
            action: 'adviser.assigned',
            entityType: 'group',
            entityId: $assignment->group_id,
            new: [
                'faculty_profile_id' => $assignment->faculty_profile_id,
                'is_override' => $assignment->is_override,
                'reason' => $assignment->reason,
            ],
        );

        // Fire assignment notification
        $this->notifyAssignment($assignment);
    }

    public function updated(AdviserAssignment $assignment): void
    {
        if (! $assignment->wasChanged('ended_at') || $assignment->ended_at === null) {
            return;
        }

        $this->audit->record(
            action: 'adviser.unassigned',
            entityType: 'group',
            entityId: $assignment->group_id,
            old: ['faculty_profile_id' => $assignment->faculty_profile_id],
            new: ['ended_at' => $assignment->ended_at->toDateTimeString()],
        );
    }

    private function notifyAssignment(AdviserAssignment $assignment): void
    {
        $group = CapstoneGroup::with(['leader.user', 'adviser.user', 'latestProposal'])->find($assignment->group_id);
        $proposal = $group?->latestProposal;

        if (! $group || ! $proposal) {
            return;
        }

        $actor = Auth::user();
        $adviser = $assignment->facultyProfile;
        $adviserName = $adviser?->user?->name ?? 'An adviser';

        $recipients = [];

        // Student (group leader)
        if ($group->leader && $group->leader->user) {
            $recipients[] = $group->leader->user;
        }

        // The assigned adviser
        if ($adviser && $adviser->user) {
            $recipients[] = $adviser->user;
        }

        // Chair(s)
        $chairs = User::where('role', 'chair')->where('is_active', true)->get();
        foreach ($chairs as $chair) {
            $recipients[] = $chair;
        }

        Notification::send($recipients, new ProposalAssigned(
            group: $group,
            proposal: $proposal,
            adviserName: $adviserName,
            actorName: $actor?->name ?? 'System',
        ));
    }
}
