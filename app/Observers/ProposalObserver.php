<?php

namespace App\Observers;

use App\Models\Proposal;
use App\Models\User;
use App\Notifications\ProposalStatusChanged;
use App\Notifications\RevisionRequested;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

/**
 * Records proposal history without every controller having to remember to.
 *
 * This is the Observer pattern doing real work: the audit row is written by
 * the model event, so a proposal changed by the API, the web form, or a
 * future artisan command is logged identically.
 *
 * The old values are captured in `updating` and written in `updated`. That
 * split is not ceremony: Laravel syncs the original attributes during save(),
 * so by the time `updated` fires, getOriginal() already returns the *new*
 * status and an audit row built there would read "approved -> approved".
 */
class ProposalObserver
{
    /**
     * Old values keyed by object id, written by updating() and consumed by
     * updated(). Observers are resolved once per application instance, so this
     * survives between events without being static.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $pending = [];

    public function __construct(private readonly AuditLogger $audit) {}

    public function created(Proposal $proposal): void
    {
        $this->audit->record(
            action: 'proposal.created',
            entityType: 'proposal',
            entityId: $proposal->id,
            new: [
                'title' => $proposal->title,
                'status' => $proposal->getRawOriginal('status'),
            ],
        );
    }

    public function updating(Proposal $proposal): void
    {
        $changed = [];

        if ($proposal->isDirty('status')) {
            $changed['status'] = [
                'from' => $proposal->getRawOriginal('status'),
                'to' => $proposal->getAttributes()['status'] ?? null,
            ];
        }

        if ($proposal->isDirty('title')) {
            $changed['title'] = [
                'from' => $proposal->getRawOriginal('title'),
                'to' => $proposal->getAttributes()['title'] ?? null,
            ];
        }

        if ($changed !== []) {
            $this->pending[spl_object_id($proposal)] = $changed;
        } else {
            // A previous save may have failed after `updating` fired (a
            // trigger rejection, for example). Never let that stale entry be
            // attributed to the next successful save of the same object.
            unset($this->pending[spl_object_id($proposal)]);
        }
    }

    public function updated(Proposal $proposal): void
    {
        $changed = $this->pending[spl_object_id($proposal)] ?? [];
        unset($this->pending[spl_object_id($proposal)]);

        if ($changed === []) {
            return;
        }

        $action = isset($changed['status'])
            ? 'proposal.status_changed'
            : 'proposal.edited';

        $this->audit->record(
            action: $action,
            entityType: 'proposal',
            entityId: $proposal->id,
            old: array_map(fn (array $c) => $c['from'], $changed),
            new: array_map(fn (array $c) => $c['to'], $changed),
        );

        // Fire notifications for status changes
        if (isset($changed['status'])) {
            $this->notifyStatusChange($proposal, $changed['status']['from'], $changed['status']['to']);
        }
    }

    private function notifyStatusChange(Proposal $proposal, string $from, string $to): void
    {
        $actor = Auth::user();
        $actorName = $actor?->name ?? 'System';

        $recipients = $this->getRecipients($proposal);

        // Status change notification
        Notification::send($recipients, new ProposalStatusChanged(
            proposal: $proposal,
            oldStatus: $from,
            newStatus: $to,
            actorName: $actorName,
        ));

        // Specific revision notification
        if ($to === 'revision') {
            Notification::send($recipients, new RevisionRequested(
                proposal: $proposal,
                notes: $proposal->decision_notes ?? 'Please revise your proposal.',
                actorName: $actorName,
            ));
        }
    }

    /**
     * @return array<int, User>
     */
    private function getRecipients(Proposal $proposal): array
    {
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

        return $recipients;
    }
}
