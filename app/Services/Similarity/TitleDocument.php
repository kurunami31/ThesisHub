<?php

namespace App\Services\Similarity;

use App\Support\TextNormalizer;

/**
 * A title prepared for comparison.
 *
 * Every strategy receives the same shape, so adding a fourth algorithm later
 * does not require touching the engine or the call sites. The tokens are passed
 * in rather than fetched, because the caller has usually already loaded them
 * for a whole page of candidates and re-querying per pair would be wasteful.
 *
 * Trigrams are derived lazily: the Jaccard strategy never needs them, and
 * computing them for every candidate would be pointless work.
 */
final class TitleDocument
{
    /** @var array<int, string> */
    private ?array $trigrams = null;

    /**
     * @param  array<string, int>  $tokens  token => term frequency
     */
    public function __construct(
        public readonly string $title,
        public readonly array $tokens,
        private readonly TextNormalizer $normalizer,
    ) {}

    /**
     * @param  array<string, int>  $tokens
     */
    public static function make(string $title, array $tokens, TextNormalizer $normalizer): self
    {
        return new self($title, $tokens, $normalizer);
    }

    /**
     * @return array<int, string>
     */
    public function trigrams(): array
    {
        return $this->trigrams ??= $this->normalizer->trigrams($this->title);
    }

    /**
     * Distinct tokens as a plain list, for set operations.
     *
     * @return array<int, string>
     */
    public function tokenList(): array
    {
        return array_keys($this->tokens);
    }

    public function isEmpty(): bool
    {
        return $this->tokens === [];
    }
}
