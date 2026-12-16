<?php

namespace Tests\Feature;

use App\Enums\ProposalStatus;
use App\Models\Proposal;
use App\Models\ProposalAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Attachments are the one upload path in the app, and it is shared by every
 * role that can see a proposal. These tests cover the private disk, versioning,
 * download, deletion and the role boundaries around all four.
 */
class ProposalAttachmentTest extends TestCase
{
    use RefreshDatabase;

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

        $programId = DB::table('programs')->insertGetId([
            'department_id' => $departmentId, 'code' => 'BSIT', 'name' => 'BS Information Technology',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $specializationId = DB::table('specializations')->insertGetId([
            'department_id' => $departmentId, 'name' => 'Web & Mobile Systems',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $termId = DB::table('academic_terms')->insertGetId([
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
            'user_id' => $this->studentA->id, 'program_id' => $programId,
            'student_number' => '2021-0001', 'year_level' => 4,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $leaderB = DB::table('student_profiles')->insertGetId([
            'user_id' => $this->studentB->id, 'program_id' => $programId,
            'student_number' => '2021-0002', 'year_level' => 4,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $groupA = DB::table('capstone_groups')->insertGetId([
            'academic_term_id' => $termId, 'program_id' => $programId,
            'leader_student_id' => $leaderA, 'adviser_id' => $adviserProfileId,
            'code' => 'BSIT-G1', 'status' => 'forming',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $groupB = DB::table('capstone_groups')->insertGetId([
            'academic_term_id' => $termId, 'program_id' => $programId,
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

    public function test_the_private_disk_is_configured_for_attachments(): void
    {
        $this->assertNotNull(config('filesystems.disks.private'));
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.private.root'));
    }

    public function test_a_student_can_upload_a_pdf_with_a_checksum_and_version(): void
    {
        Storage::fake('private');

        $this->actingAs($this->studentA)
            ->post(route('proposals.attachments.store', $this->proposalA), ['file' => $this->pdf()])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $attachment = ProposalAttachment::sole();

        $this->assertSame($this->proposalA->id, $attachment->proposal_id);
        $this->assertSame($this->studentA->id, $attachment->uploaded_by);
        $this->assertSame(1, $attachment->version);
        $this->assertSame('proposal.pdf', $attachment->original_name);
        $this->assertSame('private', $attachment->disk);
        $this->assertSame(64, strlen($attachment->checksum_sha256));
        Storage::disk('private')->assertExists($attachment->path);
    }

    public function test_uploads_are_versioned_per_proposal(): void
    {
        Storage::fake('private');

        $this->actingAs($this->studentA)
            ->post(route('proposals.attachments.store', $this->proposalA), ['file' => $this->pdf('first.pdf')])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->studentA)
            ->post(route('proposals.attachments.store', $this->proposalA), ['file' => $this->pdf('second.pdf')])
            ->assertSessionHasNoErrors();

        $this->assertSame([1, 2], ProposalAttachment::orderBy('version')->pluck('version')->all());

        // A second proposal starts its own numbering.
        $this->actingAs($this->chair)
            ->post(route('proposals.attachments.store', $this->proposalB), ['file' => $this->pdf('other.pdf')])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, ProposalAttachment::where('proposal_id', $this->proposalB->id)->value('version'));
    }

    public function test_an_authorized_user_can_download_the_original_file(): void
    {
        Storage::fake('private');

        $this->actingAs($this->studentA)
            ->post(route('proposals.attachments.store', $this->proposalA), ['file' => $this->pdf()]);

        $attachment = ProposalAttachment::sole();

        $this->actingAs($this->studentA)
            ->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertDownload('proposal.pdf');
    }

    public function test_an_uploader_can_delete_the_attachment_and_its_file(): void
    {
        Storage::fake('private');

        $this->actingAs($this->studentA)
            ->post(route('proposals.attachments.store', $this->proposalA), ['file' => $this->pdf()]);

        $attachment = ProposalAttachment::sole();
        $path = $attachment->path;

        $this->actingAs($this->studentA)
            ->delete(route('attachments.destroy', $attachment))
            ->assertRedirect();

        $this->assertDatabaseMissing('proposal_attachments', ['id' => $attachment->id]);
        Storage::disk('private')->assertMissing($path);
    }

    public function test_the_chair_can_upload_to_any_proposal(): void
    {
        Storage::fake('private');

        $this->actingAs($this->chair)
            ->post(route('proposals.attachments.store', $this->proposalB), ['file' => $this->pdf()])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('proposal_attachments', 1);
    }

    public function test_an_adviser_can_upload_to_their_own_advisees_proposal_only(): void
    {
        Storage::fake('private');

        $this->actingAs($this->adviser)
            ->post(route('proposals.attachments.store', $this->proposalA), ['file' => $this->pdf()])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->adviser)
            ->post(route('proposals.attachments.store', $this->proposalB), ['file' => $this->pdf()])
            ->assertForbidden();

        $this->actingAs($this->otherAdviser)
            ->post(route('proposals.attachments.store', $this->proposalA), ['file' => $this->pdf()])
            ->assertForbidden();

        $this->assertDatabaseCount('proposal_attachments', 1);
    }

    public function test_another_group_cannot_upload_to_the_proposal(): void
    {
        $this->actingAs($this->studentB)
            ->post(route('proposals.attachments.store', $this->proposalA), ['file' => $this->pdf()])
            ->assertForbidden();

        $this->assertDatabaseCount('proposal_attachments', 0);
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->post(route('proposals.attachments.store', $this->proposalA), ['file' => $this->pdf()])
            ->assertRedirect(route('login'));
    }

    public function test_unsupported_file_types_are_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('notes.txt', 'plain text, not a proposal');

        $this->actingAs($this->studentA)
            ->post(route('proposals.attachments.store', $this->proposalA), ['file' => $file])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('proposal_attachments', 0);
    }

    public function test_every_role_sees_an_upload_control_on_a_proposal_they_can_view(): void
    {
        $this->actingAs($this->studentA)
            ->get(route('student.proposal.show'))
            ->assertOk()
            ->assertSee('Add attachment');

        $this->actingAs($this->adviser)
            ->get(route('adviser.proposals.show', $this->proposalA))
            ->assertOk()
            ->assertSee('Add attachment');

        $this->actingAs($this->chair)
            ->get(route('chair.proposals.show', $this->proposalA))
            ->assertOk()
            ->assertSee('Upload attachment');
    }

    private function pdf(string $name = 'proposal.pdf'): UploadedFile
    {
        // MIME sniffing reads the bytes, so the fixture has to be a real PDF.
        $contents = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
            ."2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\n"
            ."trailer<</Root 1 0 R>>\n%%EOF";

        return UploadedFile::fake()->createWithContent($name, $contents);
    }
}
