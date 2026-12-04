<?php

namespace App\Models;

use App\Enums\SimilarityAlgorithm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A stored similarity score between two proposals.
 *
 * Scores are stored rather than recomputed on every page load for two reasons:
 * a reviewer needs to see the number that was true when the proposal was
 * submitted, and recomputing across 168 titles on every request would be slow.
 *
 * The unique key (proposal_id, matched_proposal_id, algorithm) means a
 * recomputation updates the existing row instead of stacking a second one.
 */
class SimilarityMatch extends Model
{
    protected $fillable = [
        'proposal_id',
        'matched_proposal_id',
        'algorithm',
        'score',
        'computed_at',
    ];

    protected function casts(): array
    {
        return [
            'algorithm' => SimilarityAlgorithm::class,
            'score' => 'float',
            'computed_at' => 'datetime',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function matchedProposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'matched_proposal_id');
    }

    /**
     * Above this, submission is refused outright.
     */
    public function isBlocking(): bool
    {
        return $this->score >= (float) config('thesishub.block_threshold');
    }

    /**
     * Above this but below blocking, the student is warned and must justify
     * the overlap.
     */
    public function isWarning(): bool
    {
        $score = $this->score;

        return $score >= (float) config('thesishub.warn_threshold')
            && $score < (float) config('thesishub.block_threshold');
    }
}
