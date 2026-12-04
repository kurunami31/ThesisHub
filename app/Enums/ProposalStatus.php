<?php

namespace App\Enums;

/**
 * The proposal lifecycle.
 *
 *   draft ──► submitted ──► under_review ──► approved
 *                 ▲              │           rejected
 *                 └── revision ◄─┘
 *
 * This table is duplicated by trg_proposals_status_guard. That is intentional:
 * the enum lets the UI hide impossible buttons, and the trigger makes the rule
 * true even for a statement that never touches this code. If they ever
 * disagree, the trigger wins and the enum is the bug.
 */
enum ProposalStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Revision = 'revision';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
            self::UnderReview => 'Under review',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Revision => 'Returned for revision',
        };
    }

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            self::Submitted => [self::UnderReview],
            self::UnderReview => [self::Approved, self::Rejected, self::Revision],
            self::Revision => [self::Submitted],
            self::Approved, self::Rejected => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * A student may still change the title and abstract.
     */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Revision;
    }

    /**
     * Once decided, the record is history. Nothing reopens it — a new idea
     * becomes a new version, not a status change.
     */
    public function isFinal(): bool
    {
        return $this === self::Approved || $this === self::Rejected;
    }

    /**
     * Maps to a CSS badge modifier, so the colour of a status is defined once.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Submitted => 'info',
            self::UnderReview => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Revision => 'warning',
        };
    }
}
