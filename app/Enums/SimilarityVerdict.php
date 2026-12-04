<?php

namespace App\Enums;

/**
 * What the engine recommends for a given title.
 *
 * The threshold values live in config; this enum only names the three
 * outcomes so the UI can colour them and the API can serialise a stable word
 * instead of a bare float.
 */
enum SimilarityVerdict: string
{
    case Block = 'block';
    case Warn = 'warn';
    case Clear = 'clear';

    public function label(): string
    {
        return match ($this) {
            self::Block => 'Too similar to an existing title',
            self::Warn => 'Possible overlap — justification required',
            self::Clear => 'No significant overlap found',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Block => 'danger',
            self::Warn => 'warning',
            self::Clear => 'success',
        };
    }

    public static function fromScore(float $score): self
    {
        $block = (float) config('thesishub.block_threshold');
        $warn = (float) config('thesishub.warn_threshold');

        return match (true) {
            $score >= $block => self::Block,
            $score >= $warn => self::Warn,
            default => self::Clear,
        };
    }
}
