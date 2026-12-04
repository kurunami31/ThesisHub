<?php

namespace App\Exceptions;

use App\Enums\ProposalStatus;
use RuntimeException;

/**
 * Raised when the UI, the API, or a queued job asks for a status change the
 * lifecycle does not allow.
 *
 * The message names both states, because the most common cause is a stale
 * browser tab: the chair already decided, and the second request is trying to
 * move an approved proposal back into review.
 */
class InvalidProposalTransitionException extends RuntimeException
{
    public function __construct(
        public readonly ProposalStatus $from,
        public readonly ProposalStatus $to,
    ) {
        parent::__construct(sprintf(
            'A proposal cannot move from "%s" to "%s".',
            $from->label(),
            $to->label(),
        ));
    }
}
