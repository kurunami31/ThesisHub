<?php

namespace App\Models;

use App\Enums\FacultyRoleName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One job a faculty member holds.
 *
 * "Adviser for BSIT in 2026-2027", "panel chair, any program", "coordinator
 * for BSCS". Several rows per person are normal; the UI shows them as badges.
 *
 * Revoking is a timestamp, never a delete, so the answer to "who approved
 * this proposal in 2024" survives a change of assignment.
 */
class FacultyRole extends Model
{
    protected $fillable = [
        'faculty_profile_id',
        'role',
        'program_id',
        'academic_term_id',
        'assigned_by',
        'assigned_at',
        'revoked_at',
        'revoked_by',
        'revocation_reason',
    ];

    protected function casts(): array
    {
        return [
            'role' => FacultyRoleName::class,
            'assigned_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function facultyProfile(): BelongsTo
    {
        return $this->belongsTo(FacultyProfile::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public function scopeForRole(Builder $query, FacultyRoleName|string $role): Builder
    {
        return $query->where('role', $role instanceof FacultyRoleName ? $role->value : $role);
    }

    /**
     * "Does this grant apply to this program?" An unscoped grant (null) applies
     * everywhere; a scoped grant applies only to its own program.
     */
    public function scopeForProgram(Builder $query, ?int $programId): Builder
    {
        if ($programId === null) {
            return $query->whereNull('program_id');
        }

        return $query->where(function (Builder $inner) use ($programId): void {
            $inner->whereNull('program_id')->orWhere('program_id', $programId);
        });
    }

    public function scopeForTerm(Builder $query, ?int $termId): Builder
    {
        if ($termId === null) {
            return $query->whereNull('academic_term_id');
        }

        return $query->where(function (Builder $inner) use ($termId): void {
            $inner->whereNull('academic_term_id')->orWhere('academic_term_id', $termId);
        });
    }
}
