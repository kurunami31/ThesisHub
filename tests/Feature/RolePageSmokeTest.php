<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\FacultyProfile;
use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Renders every role's primary screens against the demo dataset.
 *
 * The rest of the suite proves rules and policies in isolation, but nothing
 * proved that a controller and its Blade view still agree on the data being
 * passed. A pull once shipped a view that read `$submissionOpen`, which no
 * controller defined, and every proposal test still passed because none of
 * them rendered the page. One request per screen closes that gap.
 */
class RolePageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_the_admin_console_renders(): void
    {
        $user = $this->user('admin@thesishub.test');

        $this->assertPagesRender($user, [
            route('admin.users.index'),
            route('admin.users.create'),
            route('admin.users.edit', User::query()->where('role', 'student')->value('id')),
            route('admin.faculty.index'),
            route('admin.faculty.create'),
            route('admin.faculty.edit', FacultyProfile::query()->value('id')),
            route('admin.terms.index'),
            route('admin.terms.create'),
            route('admin.terms.edit', AcademicTerm::query()->value('id')),
            route('admin.reference.index'),
            route('admin.audit.index'),
            route('admin.system'),
        ]);
    }

    public function test_the_chair_console_renders(): void
    {
        $user = $this->user('chair@thesishub.test');

        $this->assertPagesRender($user, [
            route('dashboard'),
            route('chair.proposals.index'),
            route('chair.proposals.show', Proposal::query()->value('id')),
            route('chair.advisers.index'),
            route('chair.analytics.index'),
            route('chair.reports.index'),
            route('chair.reports.adviser-load'),
            route('chair.reports.proposal-summary'),
            route('chair.reports.similarity'),
        ]);
    }

    public function test_the_adviser_console_renders(): void
    {
        $user = $this->user('ramon.villaflor@thesishub.test');
        $facultyId = $user->facultyProfile->id;

        $adviseeProposal = Proposal::query()
            ->whereHas('group', fn ($query) => $query->where('adviser_id', $facultyId))
            ->value('id');

        $this->assertNotNull($adviseeProposal, 'The seeded adviser has no assigned proposal to open.');

        $this->assertPagesRender($user, [
            route('dashboard'),
            route('adviser.advisees.index'),
            route('adviser.proposals.show', $adviseeProposal),
            route('notifications.index'),
        ]);
    }

    public function test_the_student_workspace_renders(): void
    {
        $user = $this->user('student151@thesishub.test');

        $this->assertPagesRender($user, [
            route('dashboard'),
            route('student.proposal.show'),
            route('notifications.index'),
        ]);
    }

    /**
     * Request every URL as the given user and report all failures at once, so
     * one broken screen does not hide the next.
     *
     * @param  list<string>  $urls
     */
    private function assertPagesRender(User $user, array $urls): void
    {
        $failures = [];

        foreach ($urls as $url) {
            $status = $this->actingAs($user)->get($url)->getStatusCode();

            if ($status !== 200) {
                $failures[$url] = $status;
            }
        }

        $this->assertSame(
            [],
            $failures,
            "Pages did not render for {$user->role->value}: ".json_encode($failures, JSON_PRETTY_PRINT),
        );
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
