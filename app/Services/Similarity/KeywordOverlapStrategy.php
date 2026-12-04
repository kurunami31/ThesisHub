<?php

namespace App\Services\Similarity;

use App\Enums\SimilarityAlgorithm;

/**
 * Weighted Jaccard (Ruzicka) over term frequencies.
 *
 * The difference from plain Jaccard is one line of arithmetic and one real
 * behavioural change: a word that appears in both titles twice contributes
 * twice as much as a word that appears once. So
 *
 *   "Inventory System for Inventory Records"
 *   "Inventory Records and Inventory Audits"
 *
 * score higher here than under Jaccard, because "inventory" is genuinely the
 * shared subject rather than incidental vocabulary.
 *
 * This is the strategy to use when a department complains that Jaccard is
 * "missing obvious copies" — it is the same measure, with repetition counted.
 */
final class KeywordOverlapStrategy implements SimilarityStrategy
{
    public function algorithm(): SimilarityAlgorithm
    {
        return SimilarityAlgorithm::KeywordOverlap;
    }

    public function score(TitleDocument $a, TitleDocument $b): float
    {
        if ($a->isEmpty() && $b->isEmpty()) {
            return 1.0;
        }

        if ($a->isEmpty() || $b->isEmpty()) {
            return 0.0;
        }

        $shared = 0;
        $total = 0;

        foreach ($a->tokens as $token => $tfA) {
            $tfB = $b->tokens[$token] ?? 0;

            $shared += min($tfA, $tfB);
            $total += max($tfA, $tfB);
        }

        // Tokens only in B were not visited by the loop above; their weight
        // still belongs in the union.
        foreach ($b->tokens as $token => $tfB) {
            if (! isset($a->tokens[$token])) {
                $total += $tfB;
            }
        }

        return $total === 0 ? 0.0 : round($shared / $total, 4);
    }
}
