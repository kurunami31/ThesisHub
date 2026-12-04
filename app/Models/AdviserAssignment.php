<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row of adviser-assignment history.
 *
 * `capstone_groups.adviser_id` is the current pointer; this table is the log.
 * A reassignment closes the old row with `ended_at` and opens a new one, so
 * "who was advising this group in March?" stays answerable.
 */
class AdviserAssignment extends Model
{
    protected $fillable = [
        'group_id',
        'faculty_profile_id',
        'assigned_by',
        'assigned_at',
        'ended_at',
        'reason',
        'is_override',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'ended_at' => 'datetime',
            'is_override' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CapstoneGroup::class, 'group_id');
    }

    public function facultyProfile(): BelongsTo
    {
        return $this->belongsTo(FacultyProfile::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function isActive(): bool
    {
        return $this->ended_at === null;
    }
}
