<?php

namespace App\Enums;

/**
 * Whether a faculty member can take on more work right now.
 *
 * Separate from capacity on purpose. "Five of five groups" and "on study
 * leave until March" are different reasons to stop assigning somebody, and a
 * coordinator needs to see which one applies before deciding.
 */
enum AvailabilityStatus: string
{
    case Available = 'available';
    case AtCapacity = 'at_capacity';
    case OnLeave = 'on_leave';
    case Unavailable = 'unavailable';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::AtCapacity => 'At capacity',
            self::OnLeave => 'On leave',
            self::Unavailable => 'Unavailable',
            self::Inactive => 'Inactive',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::AtCapacity => 'warning',
            self::OnLeave => 'info',
            self::Unavailable => 'danger',
            self::Inactive => 'neutral',
        };
    }

    /**
     * Only an available person may be suggested or newly assigned. At capacity
     * is excluded here as well; the recommendation service reports it as a
     * warning instead of pretending the person is a candidate.
     */
    public function isAssignable(): bool
    {
        return $this === self::Available;
    }
}
