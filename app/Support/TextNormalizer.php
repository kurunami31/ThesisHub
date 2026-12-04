<?php

namespace App\Support;

/**
 * Turns a title into a set of comparable tokens.
 *
 * This class is deliberately dependency-free. The seeder, the live typing
 * check, the submission check and the audit re-run all call it, so a title
 * tokenized at import time and the same title tokenized at submission time
 * must produce byte-identical output. Any drift would make historical scores
 * meaningless.
 *
 * The pipeline is: lowercase -> strip punctuation -> split -> drop stopwords
 * and short words -> light suffix stripping.
 *
 * "Light suffix stripping" is not a real stemmer (Porter/Snowball). It is a
 * deliberate trade: a full stemmer is ~200 lines and hard to defend on stage,
 * while the four rules below handle the cases that actually occur in titles
 * ("records"/"record", "monitoring"/"monitor").
 */
class TextNormalizer
{
    /** @var array<int, string> */
    private array $stopwords;

    /**
     * @param  array<int, string>  $stopwords
     */
    public function __construct(array $stopwords = [])
    {
        $this->stopwords = array_values(array_unique(array_map('strtolower', $stopwords)));
    }

    /**
     * Lowercase, punctuation-free, single-spaced.
     *
     * Kept separate from tokenize() because the normalised string is stored in
     * proposals.normalized_title and shown to reviewers.
     */
    public function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        // Replace anything that is not a letter, digit or space with a space.
        // Hyphens and slashes become spaces so "web-based" and "web based"
        // tokenize identically.
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? '';

        // Collapse runs of whitespace, including tabs and newlines.
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return trim($text);
    }

    /**
     * @return array<string, int> token => term frequency
     */
    public function tokenize(string $text): array
    {
        $normalized = $this->normalize($text);

        if ($normalized === '') {
            return [];
        }

        $tokens = [];

        foreach (explode(' ', $normalized) as $word) {
            if (mb_strlen($word) < 3) {
                continue;
            }

            if (in_array($word, $this->stopwords, true)) {
                continue;
            }

            $stem = $this->stem($word);

            if (mb_strlen($stem) < 3) {
                continue;
            }

            $tokens[$stem] = ($tokens[$stem] ?? 0) + 1;
        }

        return $tokens;
    }

    /**
     * Four suffix rules, applied in order. Each guard checks length first so
     * we never reduce a word to two letters ("bus" must not become "bu").
     */
    public function stem(string $word): string
    {
        $length = mb_strlen($word);

        // "monitoring" -> "monitor", "recording" -> "record"
        if ($length > 6 && str_ends_with($word, 'ing')) {
            return mb_substr($word, 0, -3);
        }

        // "activities" -> "activity"
        if ($length > 5 && str_ends_with($word, 'ies')) {
            return mb_substr($word, 0, -3).'y';
        }

        // "records" -> "record", but "class" stays "class"
        if ($length > 4 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss')) {
            return mb_substr($word, 0, -1);
        }

        return $word;
    }

    /**
     * Character trigrams, used by the trigram strategy.
     *
     * Padded with two spaces on each side so that word boundaries influence
     * the comparison — "records" and "recording" share more trigrams than
     * "records" and "cord".
     *
     * @return array<int, string>
     */
    public function trigrams(string $text): array
    {
        $normalized = $this->normalize($text);

        if (mb_strlen($normalized) < 3) {
            return $normalized === '' ? [] : [$normalized];
        }

        $padded = '  '.$normalized.'  ';
        $grams = [];
        $length = mb_strlen($padded);

        for ($i = 0; $i + 3 <= $length; $i++) {
            $grams[] = mb_substr($padded, $i, 3);
        }

        return $grams;
    }
}
