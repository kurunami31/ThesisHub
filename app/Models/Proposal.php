<?php

namespace App\Models;

use App\Enums\ProposalStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proposal extends Model
{
    protected $fillable = [
        'group_id',
        'specialization_id',
        'title',
        'abstract',
        'normalized_title',
        'status',
        'version',
        'parent_id',
        'similarity_score',
        'submitted_at',
        'decided_at',
        'decided_by',
        'decision_notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProposalStatus::class,
            'similarity_score' => 'float',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'version' => 'integer',
            'external_enrichment' => 'array',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CapstoneGroup::class, 'group_id');
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    /**
     * Optional link to the proposal this one was forked from.
     *
     * The normal revision loop (revision -> submitted) increments `version` on
     * the same row, so parent_id stays null there. It exists for the case
     * where a group deliberately starts a fresh proposal based on an old one.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(ProposalToken::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(SimilarityMatch::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProposalComment::class)
            ->with('user', 'replies.user')
            ->topLevel()
            ->orderBy('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProposalAttachment::class)
            ->orderBy('version');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', [
            ProposalStatus::Submitted->value,
            ProposalStatus::UnderReview->value,
        ]);
    }

    public function scopeForTerm(Builder $query, int $termId): Builder
    {
        return $query->whereHas('group', fn (Builder $q) => $q->where('academic_term_id', $termId));
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    /**
     * The highest stored similarity score, or null when nothing came close.
     */
    public function topScore(): ?float
    {
        return $this->matches()->max('score');
    }
}
