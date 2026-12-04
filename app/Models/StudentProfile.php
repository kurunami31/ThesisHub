<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentProfile extends Model
{
    protected $fillable = [
        'user_id',
        'program_id',
        'student_number',
        'year_level',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * Groups this student leads. Distinct from membership: a leader is also a
     * member, but the leadership relationship is what the unique constraint
     * protects (one led group per term).
     */
    public function ledGroups(): HasMany
    {
        return $this->hasMany(CapstoneGroup::class, 'leader_student_id');
    }

    public function groupMemberships(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function capstoneGroups(): BelongsToMany
    {
        return $this->belongsToMany(CapstoneGroup::class, 'group_members')
            ->withPivot('role_in_group', 'joined_at')
            ->withTimestamps();
    }
}
