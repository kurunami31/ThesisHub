<?php

namespace App\Repositories\Contracts;

use App\Models\AdviserAssignment;
use App\Models\CapstoneGroup;
use App\Models\FacultyProfile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Adviser queries and the one write that matters: making an assignment.
 *
 * The write lives here rather than in a controller because it has to close the
 * previous assignment, open the new one, and update the group's pointer in the
 * same transaction. A controller that does three of those four things is a bug
 * waiting for a slow afternoon.
 */
interface AdviserRepositoryInterface
{
    public function find(int $id): ?FacultyProfile;

    /**
     * Advisers tagged with a specialization, best proficiency first.
     *
     * @return Collection<int, FacultyProfile>
     */
    public function qualifiedForSpecialization(int $specializationId): Collection;

    /**
     * Every adviser with their live load, read from v_adviser_load.
     *
     * @return SupportCollection<int, object>
     */
    public function loadBoard(): SupportCollection;

    /**
     * Advisers with at least one free slot, ordered by least loaded.
     *
     * @return SupportCollection<int, object>
     */
    public function withFreeCapacity(): SupportCollection;

    public function activeAssignmentCount(int $facultyProfileId): int;

    /**
     * Assign a group to an adviser, closing any previous assignment.
     *
     * Returns the new assignment. Throws when the adviser is full and the
     * caller did not explicitly request an override.
     */
    public function assign(
        CapstoneGroup $group,
        FacultyProfile $adviser,
        ?int $assignedByUserId,
        string $reason,
        bool $isOverride = false,
    ): AdviserAssignment;

    /**
     * End the group's current assignment without creating a new one.
     */
    public function unassign(CapstoneGroup $group, ?int $assignedByUserId, string $reason): void;
}
