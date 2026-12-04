<?php

namespace App\Exceptions;

use App\Models\FacultyProfile;
use RuntimeException;

/**
 * Thrown when an assignment would exceed the adviser's cap.
 *
 * A typed exception rather than a boolean return, because every caller has to
 * decide what to tell the user and "false" cannot carry the adviser's name or
 * their current load into the message.
 */
class AdviserAtCapacityException extends RuntimeException
{
    public function __construct(public readonly FacultyProfile $adviser)
    {
        parent::__construct(sprintf(
            '%s is already advising %d groups (limit %d).',
            $adviser->user?->name ?? 'This adviser',
            $adviser->capstoneGroups()->whereIn('status', ['forming', 'active'])->count(),
            $adviser->max_advisees,
        ));
    }

    public function adviserName(): string
    {
        return $this->adviser->user?->name ?? 'The adviser';
    }

    public function capacity(): int
    {
        return $this->adviser->max_advisees;
    }
}
