<?php

namespace App\Repositories\Eloquent;

use App\Exceptions\AdviserAtCapacityException;
use App\Models\AdviserAssignment;
use App\Models\CapstoneGroup;
use App\Models\FacultyProfile;
use App\Repositories\Contracts\AdviserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

class AdviserRepository implements AdviserRepositoryInterface
{
    public function find(int $id): ?FacultyProfile
    {
        return FacultyProfile::with(['user', 'specializations'])->find($id);
    }

    public function qualifiedForSpecialization(int $specializationId): Collection
    {
        return FacultyProfile::query()
            ->with(['user', 'specializations'])
            ->whereHas('specializations', fn ($q) => $q->where('specializations.id', $specializationId))
            ->get()
            ->sortByDesc(fn (FacultyProfile $f) => $f->proficiencyFor($specializationId))
            ->values();
    }

    public function loadBoard(): SupportCollection
    {
        // The view already computes active_groups and utilisation_pct. Reading
        // it instead of re-deriving the numbers in PHP is the point of having
        // the view: one definition, used by the dashboard and the reports.
        return DB::table('v_adviser_load')
            ->orderByDesc('utilisation_pct')
            ->get();
    }

    public function withFreeCapacity(): SupportCollection
    {
        return DB::table('v_adviser_load')
            ->where('slots_remaining', '>', 0)
            ->orderBy('utilisation_pct')
            ->get();
    }

    public function activeAssignmentCount(int $facultyProfileId): int
    {
        return (int) DB::table('adviser_assignments as aa')
            ->join('capstone_groups as cg', 'cg.id', '=', 'aa.group_id')
            ->where('aa.faculty_profile_id', $facultyProfileId)
            ->whereNull('aa.ended_at')
            ->whereIn('cg.status', ['forming', 'active'])
            ->count();
    }

    public function assign(
        CapstoneGroup $group,
        FacultyProfile $adviser,
        ?int $assignedByUserId,
        string $reason,
        bool $isOverride = false,
    ): AdviserAssignment {
        return DB::transaction(function () use ($group, $adviser, $assignedByUserId, $reason, $isOverride) {
            $active = $this->activeAssignmentCount($adviser->id);

            // Application-level check. The trigger on adviser_assignments is
            // the one that cannot be bypassed; this one exists so the caller
            // gets a typed exception instead of a raw SQLSTATE.
            if (! $isOverride && $active >= $adviser->max_advisees) {
                throw new AdviserAtCapacityException($adviser);
            }

            // Close whatever assignment this group already had. Without this,
            // reassigning leaves two active rows and the partial-unique index
            // rejects the insert — which is the constraint doing its job.
            DB::table('adviser_assignments')
                ->where('group_id', $group->id)
                ->whereNull('ended_at')
                ->update([
                    'ended_at' => now(),
                    'updated_at' => now(),
                ]);

            $assignment = AdviserAssignment::create([
                'group_id' => $group->id,
                'faculty_profile_id' => $adviser->id,
                'assigned_by' => $assignedByUserId,
                'assigned_at' => now(),
                'ended_at' => null,
                'reason' => $reason,
                'is_override' => $isOverride,
            ]);

            $group->forceFill(['adviser_id' => $adviser->id])->save();

            return $assignment;
        });
    }

    public function unassign(CapstoneGroup $group, ?int $assignedByUserId, string $reason): void
    {
        DB::transaction(function () use ($group): void {
            DB::table('adviser_assignments')
                ->where('group_id', $group->id)
                ->whereNull('ended_at')
                ->update([
                    'ended_at' => now(),
                    'updated_at' => now(),
                ]);

            $group->forceFill(['adviser_id' => null])->save();
        });
    }
}
