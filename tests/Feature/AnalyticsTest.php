<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The chair analytics screen reads five database views and computes a
 * portable median. This test exercises the real views so a broken query
 * fails here instead of in front of the panel.
 */
class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private User $chair;

    private int $termId;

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

        $this->termId = DB::table('academic_terms')->insertGetId([
            'school_year' => '2026-2027', 'semester' => '1st',
            'starts_on' => '2026-08-01', 'ends_on' => '2026-12-15', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->chair = User::create([
            'name' => 'Chair', 'email' => 'chair@test.local',
            'password' => 'password', 'role' => 'chair', 'is_active' => true,
        ]);

        $student = User::create([
            'name' => 'Student', 'email' => 'student@test.local',
            'password' => 'password', 'role' => 'student', 'is_active' => true,
        ]);

        $leaderId = DB::table('student_profiles')->insertGetId([
            'user_id' => $student->id, 'program_id' => $programId,
            'student_number' => '2021-0001', 'year_level' => 4,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $groupId = DB::table('capstone_groups')->insertGetId([
            'academic_term_id' => $this->termId, 'program_id' => $programId,
            'leader_student_id' => $leaderId, 'code' => 'BSIT-G1', 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $decidedProposalId = DB::table('proposals')->insertGetId([
            'group_id' => $groupId,
            'title' => 'Campus Shuttle Route Information Board',
            'abstract' => 'An abstract long enough to satisfy the schema.',
            'status' => 'approved',
            'version' => 1,
            'submitted_at' => now()->startOfDay()->subDays(3),
            'decided_at' => now()->startOfDay(),
            'decided_by' => $this->chair->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $reviewingProposalId = DB::table('proposals')->insertGetId([
            'group_id' => $groupId,
            'title' => 'Library Seat Reservation System',
            'abstract' => 'An abstract long enough to satisfy the schema.',
            'status' => 'under_review',
            'version' => 1,
            'submitted_at' => now()->startOfDay()->subDay(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('similarity_matches')->insert([
            'proposal_id' => $decidedProposalId,
            'matched_proposal_id' => $reviewingProposalId,
            'algorithm' => 'jaccard',
            'score' => 0.5,
            'computed_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_the_chair_can_open_the_analytics_screen(): void
    {
        $this->actingAs($this->chair)
            ->get(route('chair.analytics.index'))
            ->assertOk()
            ->assertSee('Department analytics')
            ->assertSee('Approval funnel')
            ->assertSee('Median time to decision')
            ->assertSee('Similarity distribution')
            ->assertSee('Adviser workload');
    }

    public function test_the_median_time_to_decision_is_calculated(): void
    {
        $this->actingAs($this->chair)
            ->get(route('chair.analytics.index'))
            ->assertOk()
            ->assertSee('3.0');
    }

    public function test_a_non_chair_cannot_open_the_analytics_screen(): void
    {
        $student = User::create([
            'name' => 'Outsider', 'email' => 'outsider@test.local',
            'password' => 'password', 'role' => 'student', 'is_active' => true,
        ]);

        $this->actingAs($student)
            ->get(route('chair.analytics.index'))
            ->assertForbidden();
    }
}
