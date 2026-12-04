<?php

namespace App\Exceptions;

use App\Models\Proposal;
use RuntimeException;

/**
 * Raised when a title is too close to an existing one to be submitted.
 *
 * Carries the offending matches so the controller can render the collision
 * list rather than a generic "validation failed" banner. A student who cannot
 * see *what* their title resembles cannot fix it.
 */
class ProposalBlockedException extends RuntimeException
{
    /**
     * @param  array<int, array{proposal: Proposal, score: float}>  $matches
     */
    public function __construct(
        public readonly Proposal $proposal,
        public readonly array $matches,
        public readonly float $highest,
    ) {
        parent::__construct(sprintf(
            'This title is %.0f%% similar to an existing proposal and cannot be submitted.',
            $highest * 100,
        ));
    }
}
