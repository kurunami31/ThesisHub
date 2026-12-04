<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicTerm extends Model
{
    protected $fillable = [
        'school_year',
        'semester',
        'starts_on',
        'ends_on',
        'is_active',
        'submission_opens_at',
        'submission_closes_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
            'submission_opens_at' => 'datetime',
            'submission_closes_at' => 'datetime',
        ];
    }

    public function capstoneGroups(): HasMany
    {
        return $this->hasMany(CapstoneGroup::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * '2025-2026 · 1st Semester' — used in selects and page headers.
     */
    public function label(): string
    {
        return "{$this->school_year} · {$this->semester} Semester";
    }

    public function isSubmissionOpen(): bool
    {
        if (! $this->submission_opens_at || ! $this->submission_closes_at) {
            return false;
        }

        $now = now();

        return $this->submission_opens_at->lte($now) && $this->submission_closes_at->gte($now);
    }

    public function submissionWindowReason(): ?string
    {
        if (! $this->submission_opens_at || ! $this->submission_closes_at) {
            return 'Submission window not configured for this term.';
        }

        $now = now();

        if ($now->lt($this->submission_opens_at)) {
            return "Submissions open on {$this->submission_opens_at->format('M j, Y')}.";
        }

        if ($now->gt($this->submission_closes_at)) {
            return "Submissions closed on {$this->submission_closes_at->format('M j, Y')}.";
        }

        return null;
    }
}
