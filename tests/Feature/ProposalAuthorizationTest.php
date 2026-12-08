<?php

namespace Tests\Feature;

use App\Enums\ProposalStatus;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Ownership is a different question from role, and the policy is where it is
 * answered. These tests use the real route middleware for the HTTP cases and
 * the Gate directly for the rule itself, so a future controller that forgets
 * `authorize()` still fails the policy test.
 */
class ProposalAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private int $termId;

    private int $programId;

    private User $chair;

    private User $adviser;

    private User $otherAdviser;

    private User $studentA;

    private User $studentB;

    private Proposal $proposalA;

    private Proposal $proposalB;

    protected function setUp(): void
    {
        parent::setUp();

        $departmentId = DB::table('departments')->insertGetId([
            'code' => 'CCS', 'name' => 'College of Computer Studies',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->programId = DB::table('programs')->insertGetId([
            'department_id' => $departmentId, 'code' => 'BSIT', 'name' => 'BS Information Technology',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $specializationId = DB::table('specializations')->insertGetId([
            'department_id' => $departmentId, 'name' => 'Web & Mobile Systems',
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

        $this->adviser = User::create([
            'name' => 'Adviser One', 'email' => 'adviser1@test.local',
            'password' => 'password', 'role' => 'adviser', 'is_active' => true,
        ]);

        $this->otherAdviser = User::create([
            'name' => 'Adviser Two', 'email' => 'adviser2@test.local',
            'password' => 'password', 'role' => 'adviser', 'is_active' => true,
        ]);

        $adviserProfileId = DB::table('faculty_profiles')->insertGetId([
            'user_id' => $this->adviser->id, 'department_id' => $departmentId,
            'employee_number' => 'EMP-1', 'max_advisees' => 5,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('faculty_profiles')->insert([
            'user_id' => $this->otherAdviser->id, 'department_id' => $departmentId,
            'employee_number' => 'EMP-2', 'max_advisees' => 5,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA = User::create([
            'name' => 'Student A', 'email' => 'studenta@test.local',
            'password' => 'password', 'role' => 'student', 'is_active' => true,
        ]);

        $this->studentB = User::create([
            'name' => 'Student B', 'email' => 'studentb@test.local',
            'password' => 'password', 'role' => 'student', 'is_active' => true,
        ]);

        $leaderA = DB::table('student_profiles')->insertGetId([
            'user_id' => $this->studentA->id, 'program_id' => $this->programId,
            'student_number' => '2021-0001', 'year_level' => 4,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $leaderB = DB::table('student_profiles')->insertGetId([
            'user_id' => $this->studentB->id, 'program_id' => $this->programId,
            'student_number' => '2021-0002', 'year_level' => 4,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $groupA = DB::table('capstone_groups')->insertGetId([
            'academic_term_id' => $this->termId, 'program_id' => $this->programId,
            'leader_student_id' => $leaderA, 'adviser_id' => $adviserProfileId,
            'code' => 'BSIT-G1', 'status' => 'forming',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $groupB = DB::table('capstone_groups')->insertGetId([
            'academic_term_id' => $this->termId, 'program_id' => $this->programId,
            'leader_student_id' => $leaderB, 'code' => 'BSIT-G2', 'status' => 'forming',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->proposalA = Proposal::create([
            'group_id' => $groupA, 'specialization_id' => $specializationId,
            'title' => 'Campus Shuttle Route Information Board',
            'abstract' => str_repeat('An abstract that satisfies the schema. ', 5),
            'status' => ProposalStatus::Draft, 'version' => 1,
        ]);

        $this->proposalB = Proposal::create([
            'group_id' => $groupB, 'specialization_id' => $specializationId,
            'title' => 'Dormitory Water Consumption Tracker',
            'abstract' => str_repeat('An abstract that satisfies the schema. ', 5),
            'status' => ProposalStatus::Draft, 'version' => 1,
        ]);
    }

    /**
     * The trigger refuses draft -> under_review, so fixtures walk the real
     * lifecycle rather than teleporting past the guard they are testing.
     */
    private function moveToUnderReview(Proposal $proposal): Proposal
    {
        $proposal->forceFill([
            'status' => ProposalStatus::Submitted,
            'submitted_at' => now(),
        ])->save();

        $proposal->forceFill(['status' => ProposalStatus::UnderReview])->save();

        return $proposal->fresh();
    }

    public function test_a_student_may_view_and_edit_only_their_own_group_proposal(): void
    {
        $this->assertTrue(Gate::forUser($this->studentA)->allows('view', $this->proposalA));
        $this->assertTrue(Gate::forUser($this->studentA)->allows('update', $this->proposalA));

        $this->assertFalse(Gate::forUser($this->studentA)->allows('view', $this->proposalB));
        $this->assertFalse(Gate::forUser($this->studentA)->allows('update', $this->proposalB));
    }

    public function test_a_student_can_open_their_draft_proposal_page(): void
    {
        $this->actingAs($this->studentA)
            ->get(route('student.proposal.show'))
            ->assertOk()
            ->assertSee('Campus Shuttle Route Information Board')
            ->assertDontSee('{/*');
    }

    public function test_a_student_cannot_update_another_groups_proposal_over_http(): void
    {
        $this->actingAs($this->studentA)
            ->put(route('student.proposal.update', $this->proposalB), [
                'title' => 'A completely different title for someone else',
                'abstract' => str_repeat('An abstract that satisfies the schema. ', 5),
                'specialization_id' => $this->proposalB->specialization_id,
            ])
            ->assertForbidden();
    }

    public function test_a_submitted_proposal_is_locked_to_its_owner(): void
    {
        $proposal = $this->moveToUnderReview($this->proposalA);

        $this->assertFalse(Gate::forUser($this->studentA)->allows('update', $proposal));
        $this->assertFalse(Gate::forUser($this->studentA)->allows('submit', $proposal));
    }

    public function test_an_adviser_may_read_their_own_advisees_proposal_but_not_another_advisers(): void
    {
        $this->assertTrue(Gate::forUser($this->adviser)->allows('view', $this->proposalA));
        $this->assertFalse(Gate::forUser($this->otherAdviser)->allows('view', $this->proposalA));
    }

    public function test_an_adviser_cannot_decide_even_for_their_own_advisee(): void
    {
        $proposal = $this->moveToUnderReview($this->proposalA);

        $this->assertFalse(Gate::forUser($this->adviser)->allows('decide', $proposal));
    }

    public function test_only_the_chair_may_decide_an_under_review_proposal(): void
    {
        $proposal = $this->moveToUnderReview($this->proposalA);

        $this->assertTrue(Gate::forUser($this->chair)->allows('decide', $proposal));
        $this->assertFalse(Gate::forUser($this->chair)->allows('decide', $this->proposalB->fresh()));
    }

    public function test_an_adviser_cannot_reach_the_chair_review_queue(): void
    {
        $this->actingAs($this->adviser)
            ->get(route('chair.proposals.index'))
            ->assertForbidden();
    }

    public function test_an_adviser_can_open_their_own_advisees_proposal(): void
    {
        $this->actingAs($this->adviser)
            ->get(route('adviser.proposals.show', $this->proposalA))
            ->assertOk()
            ->assertSee($this->proposalA->title);
    }

    public function test_another_adviser_cannot_open_the_same_proposal(): void
    {
        $this->actingAs($this->otherAdviser)
            ->get(route('adviser.proposals.show', $this->proposalA))
            ->assertForbidden();
    }

    public function test_a_student_may_delete_their_own_draft_over_the_api(): void
    {
        $this->actingAs($this->studentA)
            ->deleteJson("/api/proposals/{$this->proposalA->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('proposals', ['id' => $this->proposalA->id]);
    }

    public function test_a_student_cannot_delete_another_groups_or_a_submitted_proposal(): void
    {
        $this->actingAs($this->studentA)
            ->deleteJson("/api/proposals/{$this->proposalB->id}")
            ->assertForbidden();

        $submitted = $this->moveToUnderReview($this->proposalA);

        $this->actingAs($this->studentA)
            ->deleteJson("/api/proposals/{$submitted->id}")
            ->assertForbidden();
    }
}
