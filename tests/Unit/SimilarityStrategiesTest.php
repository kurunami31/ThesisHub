<?php

namespace Tests\Unit;

use App\Services\Similarity\JaccardStrategy;
use App\Services\Similarity\KeywordOverlapStrategy;
use App\Services\Similarity\TitleDocument;
use App\Services\Similarity\TrigramStrategy;
use App\Support\TextNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * The three strategies must agree on the easy cases and disagree in the way
 * their documentation claims. These tests are the evidence for that claim.
 */
class SimilarityStrategiesTest extends TestCase
{
    private TextNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->normalizer = new TextNormalizer([
            'the', 'of', 'for', 'and', 'a', 'system', 'web', 'based', 'using',
        ]);
    }

    private function doc(string $title): TitleDocument
    {
        return TitleDocument::make($title, $this->normalizer->tokenize($title), $this->normalizer);
    }

    public function test_jaccard_scores_identical_titles_as_one(): void
    {
        $strategy = new JaccardStrategy;

        $this->assertSame(1.0, $strategy->score(
            $this->doc('Barangay Records Portal'),
            $this->doc('Barangay Records Portal'),
        ));
    }

    public function test_jaccard_scores_disjoint_titles_as_zero(): void
    {
        $strategy = new JaccardStrategy;

        $this->assertSame(0.0, $strategy->score(
            $this->doc('Barangay Records Portal'),
            $this->doc('Clinic Billing Ledger'),
        ));
    }

    public function test_jaccard_uses_the_union_of_distinct_words(): void
    {
        $strategy = new JaccardStrategy;

        // {barangay, record, portal} vs {clinic, billing, record}
        // intersection 1, union 5.
        $this->assertSame(0.2, $strategy->score(
            $this->doc('Barangay Records Portal'),
            $this->doc('Clinic Billing Records'),
        ));
    }

    public function test_trigram_scores_identical_titles_as_one(): void
    {
        $strategy = new TrigramStrategy;

        $this->assertSame(1.0, $strategy->score(
            $this->doc('Barangay Records Portal'),
            $this->doc('Barangay Records Portal'),
        ));
    }

    public function test_trigram_detects_spelling_variants_that_jaccard_misses(): void
    {
        $jaccard = new JaccardStrategy;
        $trigram = new TrigramStrategy;

        $a = $this->doc('Optimisation of Clinic Scheduling');
        $b = $this->doc('Optimization of Clinic Scheduling');

        // Different tokens, so word overlap sees two different titles.
        $this->assertLessThan(0.9, $jaccard->score($a, $b));

        // Character fragments still line up almost completely.
        $this->assertGreaterThan(0.80, $trigram->score($a, $b));
    }

    public function test_weighted_overlap_rewards_repeated_subject_words(): void
    {
        $jaccard = new JaccardStrategy;
        $weighted = new KeywordOverlapStrategy;

        $a = $this->doc('Inventory Inventory Records');
        $b = $this->doc('Inventory Inventory Audits');

        // Plain Jaccard: one shared word out of three -> 0.33.
        $this->assertSame(0.3333, $jaccard->score($a, $b));

        // Weighted: "inventory" counted twice on both sides -> 0.50.
        $this->assertSame(0.5, $weighted->score($a, $b));
        $this->assertGreaterThan($jaccard->score($a, $b), $weighted->score($a, $b));
    }

    public function test_every_strategy_returns_a_score_between_zero_and_one(): void
    {
        $pairs = [
            ['Barangay Records Portal', 'Clinic Billing Ledger'],
            ['Campus Shuttle Tracking', 'Campus Shuttle Tracking with SMS'],
            ['', 'Anything at all'],
        ];

        foreach ([new JaccardStrategy, new TrigramStrategy, new KeywordOverlapStrategy] as $strategy) {
            foreach ($pairs as [$left, $right]) {
                $score = $strategy->score($this->doc($left), $this->doc($right));

                $this->assertGreaterThanOrEqual(0.0, $score);
                $this->assertLessThanOrEqual(1.0, $score);
            }
        }
    }
}
