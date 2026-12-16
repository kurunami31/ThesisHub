<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\FacultyRoleName;
use App\Exceptions\IneligibleFacultyRoleException;
use App\Models\AuditLog;
use App\Models\FacultyProfile;
use App\Models\Program;
use App\Models\User;
use App\Services\Faculty\FacultyRoleService;
use Database\Seeders\AcademicSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The Phase 1 contract: account types replace the single role, faculty jobs
 * live in `faculty_roles`, and the degree check cannot be bypassed without an
 * administrator writing down why.
 */
class FacultyRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Academic data first: the user seeder needs the CCS department and
        // the program ids the role scopes refer to.
        $this->seed([AcademicSeeder::class, UserSeeder::class]);
    }

    public function test_account_types_are_derived_from_the_legacy_role(): void
    {
        $this->assertSame(160, User::where('account_type', 'student')->count());
        $this->assertSame(13, User::where('account_type', 'faculty')->count());
        $this->assertSame(2, User::where('account_type', 'admin')->count());

        // The old column is deprecated, not removed: reports and older code
        // still read it, so the migration must leave it in place.
        $this->assertTrue(Schema::hasColumn('users', 'role'));
    }

    public function test_the_chair_is_a_program_head_and_not_an_adviser(): void
    {
        $chair = $this->user('chair@thesishub.test');

        $this->assertTrue($chair->hasFacultyRole(FacultyRoleName::ProgramHead));
        $this->assertFalse($chair->isAdviser());
    }

    public function test_a_faculty_member_can_hold_several_jobs_at_once(): void
    {
        $panelChair = $this->user('panel2@thesishub.test');

        $this->assertTrue($panelChair->hasFacultyRole(FacultyRoleName::PanelChair));
        $this->assertTrue($panelChair->hasFacultyRole(FacultyRoleName::PanelMember));
        $this->assertFalse($panelChair->isAdviser());
    }

    public function test_the_coordinator_can_advise_but_is_denied_the_chair_console(): void
    {
        $coordinator = $this->user('coordinator@thesishub.test');

        $this->assertTrue($coordinator->hasFacultyRole(FacultyRoleName::Coordinator));
        $this->assertTrue($coordinator->hasFacultyRole(FacultyRoleName::Adviser));

        $this->actingAs($coordinator)
            ->get(route('chair.proposals.index'))
            ->assertForbidden();

        $this->actingAs($coordinator)
            ->get(route('adviser.advisees.index'))
            ->assertOk();
    }

    public function test_a_student_cannot_open_faculty_or_admin_pages(): void
    {
        $student = $this->user('student151@thesishub.test');

        foreach ([
            route('chair.proposals.index'),
            route('adviser.advisees.index'),
            route('admin.users.index'),
        ] as $url) {
            $this->actingAs($student)->get($url)->assertForbidden();
        }
    }

    public function test_a_faculty_member_without_a_job_is_blocked_from_role_pages(): void
    {
        $faculty = User::create([
            'name' => 'Unassigned Faculty',
            'email' => 'unassigned@test.local',
            'password' => 'password',
            'role' => 'adviser',
            'is_active' => true,
        ]);

        DB::table('faculty_profiles')->insert([
            'user_id' => $faculty->id,
            'department_id' => DB::table('departments')->value('id'),
            'employee_number' => 'EMP-9001',
            'max_advisees' => 5,
            'degree_field' => 'Information Technology',
            'availability_status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $fresh = $faculty->fresh();

        $this->assertTrue($fresh->isFaculty());
        $this->assertFalse($fresh->isAdviser());
        $this->assertFalse($fresh->isChair());

        $this->actingAs($fresh)->get(route('adviser.advisees.index'))->assertForbidden();
        $this->actingAs($fresh)->get(route('chair.proposals.index'))->assertForbidden();
    }

    public function test_creating_a_legacy_role_sets_the_account_type_in_step(): void
    {
        $chair = User::create([
            'name' => 'Second Chair',
            'email' => 'second-chair@test.local',
            'password' => 'password',
            'role' => 'chair',
            'is_active' => true,
        ]);

        $this->assertSame(AccountType::Faculty, $chair->fresh()->account_type);
    }

    public function test_an_ineligible_degree_cannot_be_assigned_without_an_override(): void
    {
        [$profile, $program] = $this->facultyWithDegree('Accountancy');
        $admin = $this->user('admin@thesishub.test');

        try {
            app(FacultyRoleService::class)
                ->assign($profile, FacultyRoleName::Adviser, $program, null, $admin);
            $this->fail('Expected the degree check to block the assignment.');
        } catch (IneligibleFacultyRoleException $exception) {
            $this->assertStringContainsString('override', $exception->getMessage());
        }

        $this->assertDatabaseMissing('faculty_roles', [
            'faculty_profile_id' => $profile->id,
            'role' => 'adviser',
        ]);
    }

    public function test_only_an_admin_may_override_an_ineligible_degree_with_a_reason(): void
    {
        [$profile, $program] = $this->facultyWithDegree('Accountancy');
        $chair = $this->user('chair@thesishub.test');
        $admin = $this->user('admin@thesishub.test');
        $service = app(FacultyRoleService::class);

        try {
            $service->assign($profile, FacultyRoleName::Adviser, $program, null, $chair, 'I know them.');
            $this->fail('A program head must not be able to override the degree check.');
        } catch (IneligibleFacultyRoleException $exception) {
            $this->assertStringContainsString('administrator', $exception->getMessage());
        }

        $reason = 'Recognised industry expert; degree is in a related business field.';
        $grant = $service->assign($profile, FacultyRoleName::Adviser, $program, null, $admin, $reason);

        $this->assertSame(FacultyRoleName::Adviser, $grant->role);

        $log = AuditLog::query()
            ->where('action', 'faculty_role.assigned')
            ->where('entity_id', $grant->id)
            ->firstOrFail();

        $this->assertSame($reason, $log->new_values['override_reason']);
        $this->assertNotNull($log->new_values['eligibility_warning']);
        $this->assertSame($admin->id, $log->user_id);
    }

    public function test_a_role_scoped_to_one_program_does_not_apply_to_another(): void
    {
        [$profile] = $this->facultyWithDegree('Information Technology');
        $admin = $this->user('admin@thesishub.test');

        $bsit = Program::where('code', 'BSIT')->firstOrFail();
        $bscs = Program::where('code', 'BSCS')->firstOrFail();

        app(FacultyRoleService::class)
            ->assign($profile, FacultyRoleName::PanelMember, $bsit, null, $admin);

        $holder = User::findOrFail($profile->user_id);

        $this->assertTrue($holder->hasFacultyRole(FacultyRoleName::PanelMember, $bsit));
        $this->assertFalse($holder->hasFacultyRole(FacultyRoleName::PanelMember, $bscs));
        $this->assertTrue($holder->hasFacultyRole(FacultyRoleName::PanelMember));
    }

    public function test_a_revoked_job_stops_granting_access_but_keeps_its_history(): void
    {
        [$profile, $program] = $this->facultyWithDegree('Information Technology');
        $admin = $this->user('admin@thesishub.test');
        $service = app(FacultyRoleService::class);

        $grant = $service->assign($profile, FacultyRoleName::Adviser, $program, null, $admin);
        $holder = User::findOrFail($profile->user_id);

        $this->assertTrue($holder->hasFacultyRole(FacultyRoleName::Adviser));

        $service->revoke($grant, $admin, 'Moved to another department.');

        $this->assertFalse(User::findOrFail($profile->user_id)->hasFacultyRole(FacultyRoleName::Adviser));
        $this->assertNotNull($grant->fresh()->revoked_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'faculty_role.revoked',
            'entity_id' => $grant->id,
        ]);
    }

    /**
     * @return array{0: FacultyProfile, 1: Program}
     */
    private function facultyWithDegree(string $degreeField): array
    {
        $user = User::create([
            'name' => 'Degree Test Faculty',
            'email' => 'degree-'.uniqid().'@test.local',
            'password' => 'password',
            'role' => 'adviser',
            'is_active' => true,
        ]);

        $profile = FacultyProfile::create([
            'user_id' => $user->id,
            'department_id' => DB::table('departments')->value('id'),
            'employee_number' => 'EMP-'.uniqid(),
            'max_advisees' => 5,
            'degree_field' => $degreeField,
            'availability_status' => 'available',
        ]);

        return [$profile, Program::where('code', 'BSIT')->firstOrFail()];
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
