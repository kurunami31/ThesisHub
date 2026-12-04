<?php

namespace App\Observers;

use App\Models\CapstoneGroup;
use App\Services\AuditLogger;

/**
 * Logs group status changes and adviser changes.
 *
 * A group moving from forming to active is the moment it starts consuming an
 * adviser's capacity, so the date of that change is worth having in a table
 * that cannot be edited.
 */
class CapstoneGroupObserver
{
    /** @var array<int, array<string, mixed>> */
    private array $pending = [];

    public function __construct(private readonly AuditLogger $audit) {}

    public function created(CapstoneGroup $group): void
    {
        $this->audit->record(
            action: 'group.created',
            entityType: 'group',
            entityId: $group->id,
            new: [
                'code' => $group->code,
                'status' => $group->getRawOriginal('status'),
            ],
        );
    }

    public function updating(CapstoneGroup $group): void
    {
        $changed = [];

        if ($group->isDirty('status')) {
            $changed['status'] = [
                'from' => $group->getRawOriginal('status'),
                'to' => $group->getAttributes()['status'] ?? null,
            ];
        }

        if ($group->isDirty('adviser_id')) {
            $changed['adviser_id'] = [
                'from' => $group->getRawOriginal('adviser_id'),
                'to' => $group->getAttributes()['adviser_id'] ?? null,
            ];
        }

        if ($changed !== []) {
            $this->pending[spl_object_id($group)] = $changed;
        } else {
            unset($this->pending[spl_object_id($group)]);
        }
    }

    public function updated(CapstoneGroup $group): void
    {
        $changed = $this->pending[spl_object_id($group)] ?? [];
        unset($this->pending[spl_object_id($group)]);

        if ($changed === []) {
            return;
        }

        $action = isset($changed['status'])
            ? 'group.status_changed'
            : 'group.adviser_changed';

        $this->audit->record(
            action: $action,
            entityType: 'group',
            entityId: $group->id,
            old: array_map(fn (array $c) => $c['from'], $changed),
            new: array_map(fn (array $c) => $c['to'], $changed),
        );
    }
}
