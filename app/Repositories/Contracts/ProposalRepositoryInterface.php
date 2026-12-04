<?php

namespace App\Repositories\Contracts;

use App\Enums\SimilarityAlgorithm;
use App\Models\Proposal;
use App\Models\SimilarityMatch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * The query surface for proposals.
 *
 * Controllers depend on this interface, never on Eloquent directly. That is
 * the Repository pattern's actual benefit here — not "swappable databases",
 * which this project will never do, but a single definition of "the review
 * queue" and "the archive" shared by the web screens and the API, so the two
 * can never drift apart.
 */
interface ProposalRepositoryInterface
{
    public function find(int $id): ?Proposal;

    public function findOrFail(int $id): Proposal;

    /**
     * The current proposal for a group, i.e. the highest version.
     */
    public function forGroup(int $groupId): ?Proposal;

    /**
     * Everything waiting on a chair: submitted or under review.
     *
     * @return Collection<int, Proposal>
     */
    public function pendingReview(?int $termId = null): Collection;

    /**
     * @param  array{status?: string|null, term_id?: int|null, search?: string|null, specialization_id?: int|null}  $filters
     */
    public function paginateForChair(array $filters, int $perPage = 15): LengthAwarePaginator;

    /**
     * Every proposal belonging to groups led by this student.
     *
     * @return Collection<int, Proposal>
     */
    public function forStudent(int $studentProfileId): Collection;

    /**
     * Tokens for many proposals at once, keyed by proposal id.
     *
     * Loading the whole candidate set in one query and grouping in PHP is
     * dramatically faster than asking for tokens once per candidate.
     *
     * @param  array<int, int>  $proposalIds
     * @return array<int, array<string, int>> proposal id => [token => tf]
     */
    public function tokenMap(array $proposalIds): array;

    /**
     * @param  array<string, int>  $tokens
     */
    public function replaceTokens(int $proposalId, array $tokens): void;

    /**
     * Proposals to compare against: everything except the subject itself and
     * its own earlier versions.
     *
     * @return Collection<int, Proposal>
     */
    public function comparisonCandidates(int $excludeProposalId, ?int $excludeGroupId = null, ?int $limit = null): Collection;

    /**
     * The most recent proposals, for the debounced typing preview. Kept
     * separate from comparisonCandidates() so the preview never has to pass a
     * fake id to mean "no exclusion".
     *
     * @return Collection<int, Proposal>
     */
    public function recentCandidates(?int $limit = null): Collection;

    public function recordMatch(
        int $proposalId,
        int $matchedProposalId,
        SimilarityAlgorithm $algorithm,
        float $score,
    ): void;

    /**
     * @return Collection<int, SimilarityMatch>
     */
    public function matchesFor(int $proposalId, ?SimilarityAlgorithm $algorithm = null): Collection;
}
