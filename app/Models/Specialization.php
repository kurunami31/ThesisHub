<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Specialization extends Model
{
    protected $fillable = ['department_id', 'name', 'description'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * The pivot carries `proficiency`, which is the whole reason this is a
     * many-to-many with data rather than two simple lists. An adviser who
     * specializes in Networks at level 5 is a better match for a Networks
     * proposal than one tagged at level 2.
     */
    public function facultyProfiles(): BelongsToMany
    {
        return $this->belongsToMany(FacultyProfile::class, 'faculty_specializations')
            ->withPivot('proficiency')
            ->withTimestamps();
    }
}
