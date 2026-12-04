<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacultyProfile extends Model
{
    protected $fillable = [
        'user_id',
        'department_id',
        'employee_number',
        'academic_rank',
        'max_advisees',
    ];

    protected function casts(): array
    {
        return [
            'max_advisees' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function specializations(): BelongsToMany
    {
        return $this->belongsToMany(Specialization::class, 'faculty_specializations')
            ->withPivot('proficiency')
            ->withTimestamps();
    }

    /**
     * Groups currently under this adviser. Completed groups are excluded at
     * the call site, not here, so the same relation can be reused for history.
     */
    public function capstoneGroups(): HasMany
    {
        return $this->hasMany(CapstoneGroup::class, 'adviser_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AdviserAssignment::class);
    }

    public function hasCapacityForAnotherGroup(): bool
    {
        $active = $this->capstoneGroups()
            ->whereIn('status', ['forming', 'active'])
            ->count();

        return $active < $this->max_advisees;
    }

    /**
     * Proficiency for a given track, or 0 when the adviser is not tagged with
     * it. Returning 0 rather than null keeps the ranking code branch-free.
     */
    public function proficiencyFor(int $specializationId): int
    {
        $match = $this->specializations->firstWhere('id', $specializationId);

        return $match ? (int) $match->pivot->proficiency : 0;
    }
}
