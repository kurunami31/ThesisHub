<?php

namespace Tests\Feature;

use App\Exceptions\AdviserAtCapacityException;
use App\Models\CapstoneGroup;
use App\Models\FacultyProfile;
use App\Models\User;
use App\Repositories\Contracts\AdviserRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Capacity is enforced three times: in the repository, in sp_assign_adviser,
 * and in trg_assignments_capacity_guard. These tests exercise the repository
 * and the trigger together, because a change that satisfies one but not the
 * other is exactly how an override silently stops working.
 */
class AdviserCapacityTest extends TestCase
{
    use RefreshDatabase;

    private User $chair;

    private FacultyProfile $adviser;

    private CapstoneGroup $assignedGroup;

    private CapstoneGroup $waitingGroup;

    protected function setUp(): void
    {
        parent::setUp();

        $departmentId = DB::table('departments')->insertGetId([
            'code' => 'CCS', 'name' => 'College of Computer Studies',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $programId = DB::table('programs')->insertGetId([
            'department_id' => $departmentId, 'code' => 'BSIT', 'name' => 'BS Information Technology',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $termId = DB::table('academic_terms')->insertGetId([
            'school_year' => '2026-2027', 'semester' => '1st',
            'starts_on' => '2026-08-01', 'ends_on' => '2026-12-15', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->chair = User::create([
            'name' => 'Chair', 'email' => 'capacity-chair@test.local',
            'password' => 'password', 'role' => 'chair', 'is_active' => true,
        ]);

        $adviserUser = User::create([
            'name' => 'Adviser At Cap', 'email' => 'capacity-adviser@test.local',
            'password' => 'password', 'role' => 'adviser', 'is_active' => true,
        ]);

        $adviserProfileId = DB::table('faculty_profiles')->insertGetId([
            'user_id' => $adviserUser->id, 'department_id' => $departmentId,
            'employee_number' => 'EMP-CAP-1', 'max_advisees' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->adviser = FacultyProfile::findOrFail($adviserProfileId);

        $leaderA = $this->studentProfile('2021-1001', 'capacity-a@test.local');
        $leaderB = $this->studentProfile('2021-1002', 'capacity-b@test.local');

        $groupA = DB::table('capstone_groups')->insertGetId([
            'academic_term_id' => $termId, 'program_id' => $programId,
            'leader_student_id' => $leaderA, 'adviser_id' => $adviserProfileId,
            'code' => 'BSIT-CAP-1', 'status' => 'forming',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $groupB = DB::table('capstone_groups')->insertGetId([
            'academic_term_id' => $termId, 'program_id' => $programId,
            'leader_student_id' => $leaderB,
            'code' => 'BSIT-CAP-2', 'status' => 'forming',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assignedGroup = CapstoneGroup::findOrFail($groupA);
        $this->waitingGroup = CapstoneGroup::findOrFail($groupB);

        DB::table('adviser_assignments')->insert([
            'group_id' => $groupA,
            'faculty_profile_id' => $adviserProfileId,
            'assigned_by' => $this->chair->id,
            'assigned_at' => now(),
            'reason' => 'Initial assignment for the capacity fixture.',
            'is_override' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function studentProfile(string $number, string $email): int
    {
        $user = User::create([
            'name' => 'Student '.$number, 'email' => $email,
            'password' => 'password', 'role' => 'student', 'is_active' => true,
        ]);

        return DB::table('student_profiles')->insertGetId([
            'user_id' => $user->id,
            'program_id' => DB::table('programs')->where('code', 'BSIT')->value('id'),
            'student_number' => $number, 'year_level' => 4,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function repository(): AdviserRepositoryInterface
    {
        return app(AdviserRepositoryInterface::class);
    }

    public function test_an_assignment_beyond_capacity_is_rejected(): void
    {
        $this->expectException(AdviserAtCapacityException::class);

        $this->repository()->assign(
            $this->waitingGroup,
            $this->adviser,
            $this->chair->id,
            'Attempt to exceed the cap.',
        );
    }

    public function test_a_chair_override_is_allowed_and_recorded(): void
    {
        $assignment = $this->repository()->assign(
            $this->waitingGroup,
            $this->adviser,
            $this->chair->id,
            'Approved exception for a late transfer.',
            true,
        );

        $this->assertTrue((bool) $assignment->is_override);
        $this->assertDatabaseHas('adviser_assignments', [
            'id' => $assignment->id,
            'is_override' => 1,
        ]);
    }

    public function test_a_completed_group_no_longer_consumes_a_slot(): void
    {
        // The status guard permits forming -> completed; the capacity count
        // must follow the group, not just the open assignment row.
        $this->assignedGroup->forceFill(['status' => 'completed'])->save();

        $assignment = $this->repository()->assign(
            $this->waitingGroup,
            $this->adviser,
            $this->chair->id,
            'Replacement for a completed group.',
        );

        $this->assertSame($this->waitingGroup->id, $assignment->group_id);
    }
}
