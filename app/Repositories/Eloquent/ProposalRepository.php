<?php

namespace App\Repositories\Eloquent;

use App\Enums\SimilarityAlgorithm;
use App\Models\Proposal;
use App\Models\SimilarityMatch;
use App\Repositories\Contracts\ProposalRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProposalRepository implements ProposalRepositoryInterface
{
    public function find(int $id): ?Proposal
    {
        return Proposal::find($id);
    }

    public function findOrFail(int $id): Proposal
    {
        return Proposal::findOrFail($id);
    }

    public function forGroup(int $groupId): ?Proposal
    {
        return Proposal::where('group_id', $groupId)
            ->orderByDesc('version')
            ->first();
    }

    public function pendingReview(?int $termId = null): Collection
    {
        return Proposal::query()
            ->with(['group.leader.user', 'group.program', 'specialization'])
            ->pending()
            ->when($termId !== null, fn ($q) => $q->forTerm($termId))
            ->orderBy('submitted_at')
            ->get();
    }

    public function paginateForChair(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return Proposal::query()
            ->with(['group.leader.user', 'group.program', 'specialization', 'decidedBy'])
            ->when(
                ! empty($filters['status']),
                fn ($q) => $q->where('status', $filters['status'])
            )
            ->when(
                ! empty($filters['term_id']),
                fn ($q) => $q->forTerm((int) $filters['term_id'])
            )
            ->when(
                ! empty($filters['specialization_id']),
                fn ($q) => $q->where('specialization_id', (int) $filters['specialization_id'])
            )
            ->when(
                ! empty($filters['search']),
                // LIKE rather than the FULLTEXT index: the search box is a
                // title lookup, and a substring match on a 255-char column is
                // fast enough at this scale while being predictable for the
                // user ("barangay" finds it mid-title).
                fn ($q) => $q->where('title', 'like', '%'.$filters['search'].'%')
            )
            ->orderByRaw("FIELD(status, 'submitted', 'under_review', 'revision', 'draft', 'approved', 'rejected')")
            ->orderByDesc('submitted_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function forStudent(int $studentProfileId): Collection
    {
        return Proposal::query()
            ->with(['group', 'specialization'])
            ->whereHas('group', fn ($q) => $q->where('leader_student_id', $studentProfileId))
            ->orderByDesc('created_at')
            ->get();
    }

    public function tokenMap(array $proposalIds): array
    {
        if ($proposalIds === []) {
            return [];
        }

        $rows = \DB::table('proposal_tokens')
            ->whereIn('proposal_id', $proposalIds)
            ->get(['proposal_id', 'token', 'tf']);

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row->proposal_id][$row->token] = (int) $row->tf;
        }

        return $map;
    }

    public function replaceTokens(int $proposalId, array $tokens): void
    {
        \DB::transaction(function () use ($proposalId, $tokens): void {
            \DB::table('proposal_tokens')->where('proposal_id', $proposalId)->delete();

            if ($tokens === []) {
                return;
            }

            $rows = [];

            foreach ($tokens as $token => $tf) {
                $rows[] = ['proposal_id' => $proposalId, 'token' => $token, 'tf' => $tf];
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                \DB::table('proposal_tokens')->insert($chunk);
            }
        });
    }

    public function comparisonCandidates(int $excludeProposalId, ?int $excludeGroupId = null, ?int $limit = null): Collection
    {
        return Proposal::query()
            ->where('id', '<>', $excludeProposalId)
            ->when($excludeGroupId !== null, fn ($q) => $q->where('group_id', '<>', $excludeGroupId))
            ->orderByDesc('id')
            ->when($limit !== null, fn ($q) => $q->limit($limit))
            ->get(['id', 'group_id', 'title', 'status', 'similarity_score', 'created_at']);
    }

    public function recentCandidates(?int $limit = null): Collection
    {
        return Proposal::query()
            ->orderByDesc('id')
            ->when($limit !== null, fn ($q) => $q->limit($limit))
            ->get(['id', 'group_id', 'title', 'status', 'similarity_score', 'created_at']);
    }

    public function recordMatch(
        int $proposalId,
        int $matchedProposalId,
        SimilarityAlgorithm $algorithm,
        float $score,
    ): void {
        // updateOrInsert rather than insert: recomputation must refresh a
        // score, not stack a duplicate that makes the report disagree with
        // itself.
        \DB::table('similarity_matches')->updateOrInsert(
            [
                'proposal_id' => $proposalId,
                'matched_proposal_id' => $matchedProposalId,
                'algorithm' => $algorithm->value,
            ],
            [
                'score' => round($score, 4),
                'computed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function matchesFor(int $proposalId, ?SimilarityAlgorithm $algorithm = null): Collection
    {
        return SimilarityMatch::query()
            ->with('matchedProposal.group')
            ->where('proposal_id', $proposalId)
            ->when($algorithm !== null, fn ($q) => $q->where('algorithm', $algorithm->value))
            ->orderByDesc('score')
            ->get();
    }
}
