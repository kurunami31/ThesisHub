<?php

namespace Tests\Feature;

use App\Enums\ProposalStatus;
use App\Exceptions\InvalidProposalTransitionException;
use App\Exceptions\ProposalBlockedException;
use App\Models\Proposal;
use App\Models\User;
use App\Services\Proposals\ProposalStateMachine;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The lifecycle is the rule the whole system exists to enforce, so it is tested
 * against the real schema — including the trigger — rather than a mock.
 */
class ProposalStateMachineTest extends TestCase
{
    use RefreshDatabase;

    private int $termId;

    private int $programId;

    private int $liveGroupId;

    private int $archiveGroupId;

    private User $student;

    private User $adviser;

    private User $chair;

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

        DB::table('specializations')->insert([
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
            'name' => 'Adviser', 'email' => 'adviser@test.local',
            'password' => 'password', 'role' => 'adviser', 'is_active' => true,
        ]);

        DB::table('faculty_profiles')->insert([
            'user_id' => $this->adviser->id, 'department_id' => $departmentId,
            'employee_number' => 'EMP-1', 'max_advisees' => 5,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->student = User::create([
            'name' => 'Student One', 'email' => 'student1@test.local',
            'password' => 'password', 'role' => 'student', 'is_active' => true,
        ]);

        $archiveStudent = User::create([
            'name' => 'Student Two', 'email' => 'student2@test.local',
            'password' => 'password', 'role' => 'student', 'is_active' => true,
        ]);

        $leaderId = DB::table('student_profiles')->insertGetId([
            'user_id' => $this->student->id, 'program_id' => $this->programId,
            'student_number' => '2021-0001', 'year_level' => 4,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $archiveLeaderId = DB::table('student_profiles')->insertGetId([
            'user_id' => $archiveStudent->id, 'program_id' => $this->programId,
            'student_number' => '2021-0002', 'year_level' => 4,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->liveGroupId = DB::table('capstone_groups')->insertGetId([
            'academic_term_id' => $this->termId, 'program_id' => $this->programId,
            'leader_student_id' => $leaderId, 'code' => 'BSIT-G1', 'status' => 'forming',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->archiveGroupId = DB::table('capstone_groups')->insertGetId([
            'academic_term_id' => $this->termId, 'program_id' => $this->programId,
            'leader_student_id' => $archiveLeaderId, 'code' => 'BSIT-G2', 'status' => 'completed',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function makeProposal(int $groupId, string $title, ProposalStatus $status): Proposal
    {
        return Proposal::create([
            'group_id' => $groupId,
            'title' => $title,
            'abstract' => 'An abstract long enough to satisfy the schema.',
            'status' => $status,
            'version' => 1,
        ]);
    }

    private function machine(): ProposalStateMachine
    {
        return app(ProposalStateMachine::class);
    }

    public function test_a_clean_draft_can_be_submitted(): void
    {
        $proposal = $this->makeProposal(
            $this->liveGroupId,
            'Campus Shuttle Route Information Board',
            ProposalStatus::Draft,
        );

        $this->machine()->transition($proposal, ProposalStatus::Submitted, $this->student);

        $fresh = $proposal->fresh();

        $this->assertSame(ProposalStatus::Submitted, $fresh->status);
        $this->assertNotNull($fresh->submitted_at);
    }

    public function test_submission_writes_an_audit_row(): void
    {
        $proposal = $this->makeProposal(
            $this->liveGroupId,
            'Campus Shuttle Route Information Board',
            ProposalStatus::Draft,
        );

        $this->machine()->transition($proposal, ProposalStatus::Submitted, $this->student);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'proposal.status_changed',
            'entity_type' => 'proposal',
            'entity_id' => $proposal->id,
        ]);
    }

    public function test_a_near_duplicate_is_blocked_and_stays_a_draft(): void
    {
        $this->makeProposal(
            $this->archiveGroupId,
            'Barangay Resident Profiling and Certificate Issuance System',
            ProposalStatus::Approved,
        );

        $draft = $this->makeProposal(
            $this->liveGroupId,
            'Barangay Resident Profiling and Certificate Issuance Portal',
            ProposalStatus::Draft,
        );

        try {
            $this->machine()->transition($draft, ProposalStatus::Submitted, $this->student);
            $this->fail('Expected the submission to be blocked.');
        } catch (ProposalBlockedException $exception) {
            $this->assertGreaterThanOrEqual(0.70, $exception->highest);
        }

        $fresh = $draft->fresh();

        $this->assertSame(ProposalStatus::Draft, $fresh->status);
        $this->assertNull($fresh->submitted_at);

        // The score is still recorded so the chair can see why it was refused.
        $this->assertGreaterThanOrEqual(0.70, (float) $fresh->similarity_score);
    }

    public function test_an_approved_proposal_cannot_be_resubmitted(): void
    {
        $proposal = $this->makeProposal(
            $this->liveGroupId,
            'Campus Shuttle Route Information Board',
            ProposalStatus::Approved,
        );

        $this->expectException(InvalidProposalTransitionException::class);

        $this->machine()->transition($proposal, ProposalStatus::Submitted, $this->student);
    }

    public function test_an_adviser_cannot_approve(): void
    {
        $proposal = $this->makeProposal(
            $this->liveGroupId,
            'Campus Shuttle Route Information Board',
            ProposalStatus::UnderReview,
        );

        $this->expectException(\DomainException::class);

        $this->machine()->transition($proposal, ProposalStatus::Approved, $this->adviser);
    }

    public function test_the_chair_can_approve_and_the_decision_is_attributed(): void
    {
        $proposal = $this->makeProposal(
            $this->liveGroupId,
            'Campus Shuttle Route Information Board',
            ProposalStatus::UnderReview,
        );

        $this->machine()->transition($proposal, ProposalStatus::Approved, $this->chair, 'Approved.');

        $fresh = $proposal->fresh();

        $this->assertSame(ProposalStatus::Approved, $fresh->status);
        $this->assertSame($this->chair->id, $fresh->decided_by);
        $this->assertNotNull($fresh->decided_at);
        $this->assertSame('Approved.', $fresh->decision_notes);
    }

    public function test_resubmitting_after_a_revision_increments_the_version(): void
    {
        $proposal = $this->makeProposal(
            $this->liveGroupId,
            'Campus Shuttle Route Information Board',
            ProposalStatus::Revision,
        );

        $this->machine()->transition($proposal, ProposalStatus::Submitted, $this->student);

        $fresh = $proposal->fresh();

        $this->assertSame(ProposalStatus::Submitted, $fresh->status);
        $this->assertSame(2, $fresh->version);
    }

    public function test_the_database_trigger_refuses_an_illegal_transition_written_directly(): void
    {
        $proposal = $this->makeProposal(
            $this->liveGroupId,
            'Campus Shuttle Route Information Board',
            ProposalStatus::Draft,
        );

        // Bypass the state machine entirely, as a raw SQL statement or a bug
        // would. The trigger must still refuse it.
        $this->expectException(QueryException::class);

        DB::table('proposals')->where('id', $proposal->id)->update(['status' => 'approved']);
    }
}
