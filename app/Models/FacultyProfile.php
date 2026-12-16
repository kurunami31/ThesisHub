<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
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
        'highest_degree',
        'degree_field',
        'availability_status',
        'availability_note',
    ];

    protected function casts(): array
    {
        return [
            'max_advisees' => 'integer',
            'availability_status' => AvailabilityStatus::class,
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

    /**
     * The jobs this person holds. Several at once is normal; revoked rows are
     * kept and filtered out by FacultyRole::active() at the call site.
     */
    public function facultyRoles(): HasMany
    {
        return $this->hasMany(FacultyRole::class);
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
        return $this->remainingCapacity() > 0;
    }

    /**
     * How many more groups this adviser can take. Used by the recommendation
     * service and the load board; never negative, because "minus two slots"
     * is not a quantity anybody can act on.
     */
    public function remainingCapacity(): int
    {
        $active = $this->capstoneGroups()
            ->whereIn('status', ['forming', 'active'])
            ->count();

        return max(0, (int) $this->max_advisees - $active);
    }

    /**
     * Whether new work may be assigned right now. Capacity and availability
     * are different reasons to say no, and both have to be checked: somebody
     * can have a free slot while on study leave, and somebody can be
     * "available" with every slot already taken.
     */
    public function isAssignable(): bool
    {
        return $this->availability_status === AvailabilityStatus::Available
            && $this->hasCapacityForAnotherGroup();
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
