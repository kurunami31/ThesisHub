<?php

namespace App\Models;

use App\Enums\GroupStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A capstone group.
 *
 * The table is `capstone_groups` because GROUPS is a reserved word in MySQL 8
 * (window-frame syntax), and every raw SQL statement would otherwise need
 * backticks around it.
 */
class CapstoneGroup extends Model
{
    protected $table = 'capstone_groups';

    protected $fillable = [
        'academic_term_id',
        'program_id',
        'leader_student_id',
        'adviser_id',
        'code',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => GroupStatus::class,
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function leader(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'leader_student_id');
    }

    public function adviser(): BelongsTo
    {
        return $this->belongsTo(FacultyProfile::class, 'adviser_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(GroupMember::class, 'group_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(StudentProfile::class, 'group_members')
            ->withPivot('role_in_group', 'joined_at')
            ->withTimestamps();
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class, 'group_id');
    }

    /**
     * The current proposal. A group may accumulate versions over a term, but
     * only the highest version is the one under consideration.
     */
    public function latestProposal(): HasOne
    {
        return $this->hasOne(Proposal::class, 'group_id')->latestOfMany('version');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AdviserAssignment::class, 'group_id');
    }

    public function scopeForTerm(Builder $query, int $termId): Builder
    {
        return $query->where('academic_term_id', $termId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['forming', 'active']);
    }

    public function isFull(): bool
    {
        return $this->adviser_id !== null
            && $this->adviser !== null
            && ! $this->adviser->hasCapacityForAnotherGroup();
    }
}
