<?php

namespace App\Services\Similarity;

use App\Enums\SimilarityAlgorithm;

/**
 * Jaccard index over distinct tokens: |A ∩ B| / |A ∪ B|.
 *
 * Chosen as the default because it is the one measure a student can be told
 * about in a single sentence and then reason about themselves: "the share of
 * distinct words the two titles have in common".
 *
 * Its weakness is deliberate and documented: it ignores repetition, so
 * "Inventory System for Inventory Records" and "Inventory Records" score the
 * same as their distinct-word versions. The weighted strategy exists for the
 * case where that matters.
 */
final class JaccardStrategy implements SimilarityStrategy
{
    public function algorithm(): SimilarityAlgorithm
    {
        return SimilarityAlgorithm::Jaccard;
    }

    public function score(TitleDocument $a, TitleDocument $b): float
    {
        $left = $a->tokenList();
        $right = $b->tokenList();

        if ($left === [] && $right === []) {
            return 1.0;
        }

        if ($left === [] || $right === []) {
            return 0.0;
        }

        $intersection = count(array_intersect($left, $right));
        $union = count($left) + count($right) - $intersection;

        return $union === 0 ? 0.0 : round($intersection / $union, 4);
    }
}
