<?php

namespace App\Enums;

/**
 * The similarity measures the engine can use.
 *
 * Kept as an enum so the strategy factory can resolve by a value that came
 * from a request, a database row, or a config file, and so an unknown value
 * fails loudly instead of falling through to a default.
 */
enum SimilarityAlgorithm: string
{
    case Jaccard = 'jaccard';
    case Trigram = 'trigram';
    case KeywordOverlap = 'keyword_overlap';

    public function label(): string
    {
        return match ($this) {
            self::Jaccard => 'Word overlap (Jaccard)',
            self::Trigram => 'Character similarity (trigram)',
            self::KeywordOverlap => 'Weighted keyword overlap',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Jaccard => 'Share of distinct words the two titles have in common. Ignores repeated words.',
            self::Trigram => 'Share of three-letter fragments in common. Catches misspellings and word variants.',
            self::KeywordOverlap => 'Like Jaccard, but a word repeated in both titles counts for more.',
        };
    }
}
