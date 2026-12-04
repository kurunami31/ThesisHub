<?php

namespace App\Services\Similarity;

use App\Enums\SimilarityAlgorithm;

/**
 * Trigram similarity over the normalised title string.
 *
 * Where Jaccard compares whole words, this compares overlapping three-letter
 * fragments. That makes it tolerant of the two things word-level comparison
 * cannot see: spelling variants ("optimisation"/"optimization") and partial
 * word overlap ("inventory"/"inventories" after stemming fails).
 *
 * It is noisier by nature — two unrelated English titles share a surprising
 * number of trigrams — which is why it is not the default and why the block
 * threshold is not applied to it without a human looking.
 */
final class TrigramStrategy implements SimilarityStrategy
{
    public function algorithm(): SimilarityAlgorithm
    {
        return SimilarityAlgorithm::Trigram;
    }

    public function score(TitleDocument $a, TitleDocument $b): float
    {
        $left = $a->trigrams();
        $right = $b->trigrams();

        if ($left === [] && $right === []) {
            return 1.0;
        }

        if ($left === [] || $right === []) {
            return 0.0;
        }

        // Multiset intersection: a trigram appearing twice in both titles
        // counts twice. Counting distinct trigrams instead would let a short
        // title match a long one too easily.
        $counts = [];

        foreach ($left as $gram) {
            $counts[$gram] = ($counts[$gram] ?? 0) + 1;
        }

        $intersection = 0;

        foreach ($right as $gram) {
            if (($counts[$gram] ?? 0) > 0) {
                $counts[$gram]--;
                $intersection++;
            }
        }

        $union = count($left) + count($right) - $intersection;

        return $union === 0 ? 0.0 : round($intersection / $union, 4);
    }
}
