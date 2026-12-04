<?php

namespace App\Services\Similarity;

use App\Enums\SimilarityAlgorithm;
use App\Enums\SimilarityVerdict;
use App\Models\Proposal;
use App\Repositories\Contracts\ProposalRepositoryInterface;
use App\Support\TextNormalizer;

/**
 * The context object of the Strategy pattern.
 *
 * It owns three things and delegates everything else:
 *
 *   1. resolving an algorithm name to a strategy,
 *   2. turning a proposal (or a raw title) into a TitleDocument,
 *   3. running the comparison across a candidate set and deciding the verdict.
 *
 * It contains no similarity arithmetic itself. If a fourth algorithm is added,
 * this class does not change — a new strategy is registered and the enum gains
 * a case.
 */
final class SimilarityEngine
{
    /** @var array<string, SimilarityStrategy> */
    private array $strategies = [];

    /**
     * @param  iterable<SimilarityStrategy>  $strategies
     */
    public function __construct(
        private readonly ProposalRepositoryInterface $proposals,
        private readonly TextNormalizer $normalizer,
        iterable $strategies,
    ) {
        foreach ($strategies as $strategy) {
            $this->strategies[$strategy->algorithm()->value] = $strategy;
        }
    }

    public function strategy(?SimilarityAlgorithm $algorithm = null): SimilarityStrategy
    {
        $algorithm ??= SimilarityAlgorithm::from(config('thesishub.default_algorithm'));

        if (! isset($this->strategies[$algorithm->value])) {
            throw new \InvalidArgumentException("No strategy registered for [{$algorithm->value}].");
        }

        return $this->strategies[$algorithm->value];
    }

    public function score(TitleDocument $a, TitleDocument $b, ?SimilarityAlgorithm $algorithm = null): float
    {
        return $this->strategy($algorithm)->score($a, $b);
    }

    /**
     * @param  array<string, int>|null  $tokens  pass when already loaded
     */
    public function documentFor(Proposal $proposal, ?array $tokens = null): TitleDocument
    {
        $tokens ??= $this->proposals->tokenMap([$proposal->id])[$proposal->id] ?? [];

        // A proposal whose tokens were never indexed (imported before the
        // engine existed, or edited outside the app) still gets compared
        // correctly by tokenizing on the fly.
        if ($tokens === [] && $proposal->title !== '') {
            $tokens = $this->normalizer->tokenize($proposal->title);
        }

        return TitleDocument::make($proposal->title, $tokens, $this->normalizer);
    }

    /**
     * Compare a submitted proposal against the whole archive and store the
     * matches worth keeping.
     *
     * @return array{
     *     verdict: SimilarityVerdict,
     *     highest: float,
     *     algorithm: SimilarityAlgorithm,
     *     matches: array<int, array{proposal: Proposal, score: float}>
     * }
     */
    public function checkAgainstArchive(
        Proposal $subject,
        ?SimilarityAlgorithm $algorithm = null,
        ?int $limit = null,
    ): array {
        $algorithm ??= SimilarityAlgorithm::from(config('thesishub.default_algorithm'));

        $candidates = $this->proposals->comparisonCandidates(
            $subject->id,
            $subject->group_id,
            $limit,
        );

        $tokenMap = $this->proposals->tokenMap($candidates->pluck('id')->all());
        $mine = $this->documentFor($subject);

        $matches = [];
        $highest = 0.0;

        foreach ($candidates as $candidate) {
            $theirs = $this->documentFor($candidate, $tokenMap[$candidate->id] ?? []);
            $score = $this->score($mine, $theirs, $algorithm);

            if ($score <= 0.0) {
                continue;
            }

            $highest = max($highest, $score);
            $matches[] = ['proposal' => $candidate, 'score' => $score];
        }

        usort($matches, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        // Only the ones a human would want to see are stored. Keeping every
        // 0.02 pair would make the duplicates view useless and the table large.
        $floor = (float) config('thesishub.warn_threshold') / 2;

        foreach ($matches as $match) {
            if ($match['score'] < $floor) {
                break;
            }

            $this->proposals->recordMatch(
                $subject->id,
                $match['proposal']->id,
                $algorithm,
                $match['score'],
            );
        }

        return [
            'verdict' => SimilarityVerdict::fromScore($highest),
            'highest' => round($highest, 4),
            'algorithm' => $algorithm,
            'matches' => array_slice($matches, 0, 10),
        ];
    }

    /**
     * Live check for the typing indicator. Compares a raw title against the
     * most recent N archived proposals and returns the top few. It does not
     * write anything, and it deliberately uses a smaller candidate set so the
     * response stays inside a debounce window.
     *
     * @return array<int, array{proposal: Proposal, score: float}>
     */
    public function previewAgainstArchive(
        string $title,
        ?SimilarityAlgorithm $algorithm = null,
        ?int $limit = null,
        ?int $excludeProposalId = null,
    ): array {
        $algorithm ??= SimilarityAlgorithm::from(config('thesishub.default_algorithm'));
        $limit ??= (int) config('thesishub.candidate_limit');

        $candidates = $this->proposals->recentCandidates($limit);

        if ($excludeProposalId !== null) {
            // A student editing a draft must not be told their own title is a
            // 100% match with itself.
            $candidates = $candidates
                ->reject(fn (Proposal $proposal) => $proposal->id === $excludeProposalId)
                ->values();
        }
        $tokenMap = $this->proposals->tokenMap($candidates->pluck('id')->all());

        $mine = TitleDocument::make($title, $this->normalizer->tokenize($title), $this->normalizer);

        if ($mine->isEmpty()) {
            return [];
        }

        $matches = [];

        foreach ($candidates as $candidate) {
            $theirs = $this->documentFor($candidate, $tokenMap[$candidate->id] ?? []);
            $score = $this->score($mine, $theirs, $algorithm);

            if ($score >= (float) config('thesishub.warn_threshold')) {
                $matches[] = ['proposal' => $candidate, 'score' => $score];
            }
        }

        usort($matches, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        return array_slice($matches, 0, 5);
    }
}
