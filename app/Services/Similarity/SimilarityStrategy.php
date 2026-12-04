<?php

namespace App\Services\Similarity;

use App\Enums\SimilarityAlgorithm;

/**
 * The contract every similarity algorithm implements.
 *
 * This is the Strategy pattern's interface. The engine depends on this and
 * never on a concrete class, which is what lets the algorithm be chosen at
 * runtime from configuration, a request parameter, or a stored match row.
 */
interface SimilarityStrategy
{
    /**
     * Which enum case this strategy implements. Used by the engine to register
     * and resolve strategies without a switch statement.
     */
    public function algorithm(): SimilarityAlgorithm;

    /**
     * A score in [0, 1], where 1 means the two titles are identical after
     * normalisation and 0 means they share nothing.
     */
    public function score(TitleDocument $a, TitleDocument $b): float;
}
