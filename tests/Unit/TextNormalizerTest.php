<?php

namespace Tests\Unit;

use App\Support\TextNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * The tokenizer is the foundation of every similarity score, so its behaviour
 * is pinned here rather than discovered later through a strange match.
 */
class TextNormalizerTest extends TestCase
{
    private TextNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->normalizer = new TextNormalizer([
            'the', 'of', 'for', 'and', 'system', 'web', 'based', 'using',
        ]);
    }

    public function test_it_lowercases_strips_punctuation_and_collapses_space(): void
    {
        $this->assertSame(
            'barangay records portal',
            $this->normalizer->normalize('  Barangay   RECORDS — Portal!!  '),
        );
    }

    public function test_hyphens_and_slashes_become_word_boundaries(): void
    {
        $this->assertSame('web based', $this->normalizer->normalize('web-based'));
        $this->assertSame('in out', $this->normalizer->normalize('in/out'));
    }

    public function test_it_drops_stopwords_and_very_short_words(): void
    {
        $tokens = $this->normalizer->tokenize('A Web-Based System for the Barangay');

        $this->assertArrayNotHasKey('web', $tokens);
        $this->assertArrayNotHasKey('based', $tokens);
        $this->assertArrayNotHasKey('system', $tokens);
        $this->assertArrayNotHasKey('the', $tokens);
        $this->assertArrayNotHasKey('a', $tokens);
        $this->assertArrayHasKey('barangay', $tokens);
    }

    public function test_it_stems_plural_and_gerund_forms(): void
    {
        $this->assertSame('record', $this->normalizer->stem('records'));
        $this->assertSame('monitor', $this->normalizer->stem('monitoring'));
        $this->assertSame('activity', $this->normalizer->stem('activities'));
    }

    public function test_it_does_not_strip_double_s(): void
    {
        $this->assertSame('class', $this->normalizer->stem('class'));
    }

    public function test_plural_and_singular_tokenize_to_the_same_key(): void
    {
        $singular = $this->normalizer->tokenize('Record');
        $plural = $this->normalizer->tokenize('Records');

        $this->assertSame(array_keys($singular), array_keys($plural));
    }

    public function test_term_frequency_is_counted_after_stemming(): void
    {
        $tokens = $this->normalizer->tokenize('Record records recording');

        $this->assertSame(3, $tokens['record']);
    }

    public function test_trigrams_are_padded_at_word_boundaries(): void
    {
        $grams = $this->normalizer->trigrams('abc');

        // "  abc  " -> '  a', ' ab', 'abc', 'bc ', 'c  '
        $this->assertContains('abc', $grams);
        $this->assertCount(5, $grams);
    }

    public function test_empty_text_produces_no_tokens(): void
    {
        $this->assertSame([], $this->normalizer->tokenize('   '));
        $this->assertSame([], $this->normalizer->trigrams(''));
    }
}
