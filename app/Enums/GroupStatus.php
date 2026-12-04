<?php

namespace App\Enums;

/**
 * Group lifecycle. Deliberately simpler than the proposal lifecycle: a group
 * moves forward and never loops back.
 *
 *   forming ──► active ──► completed
 */
enum GroupStatus: string
{
    case Forming = 'forming';
    case Active = 'active';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Forming => 'Forming',
            self::Active => 'Active',
            self::Completed => 'Completed',
        };
    }

    public function isOpen(): bool
    {
        return $this !== self::Completed;
    }

    /**
     * Badge tone, so a group's colour is defined once rather than in each view.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Forming => 'neutral',
            self::Active => 'info',
            self::Completed => 'success',
        };
    }

    /**
     * Groups that occupy an adviser's capacity. Completed groups are history
     * and must not count against the cap, or every adviser would fill up
     * permanently after a few years.
     */
    public function consumesCapacity(): bool
    {
        return $this === self::Forming || $this === self::Active;
    }
}
