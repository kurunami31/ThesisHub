<?php

namespace App\Http\Controllers;

use App\Enums\ProposalStatus;
use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\CapstoneGroup;
use App\Models\Proposal;
use App\Models\User;
use App\Repositories\Contracts\AdviserRepositoryInterface;
use App\Repositories\Contracts\ProposalRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * One route, four dashboards.
 *
 * The role decides which view is rendered, but all three read the same
 * academic term and the same proposal statuses — so "this term" means the same
 * thing on every screen.
 */
class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        AdviserRepositoryInterface $advisers,
        ProposalRepositoryInterface $proposals,
    ): View {
        $user = $request->user();
        $term = AcademicTerm::active()->first();

        return match ($user->role) {
            Role::Chair => $this->chairDashboard($term, $advisers),
            Role::Adviser => $this->adviserDashboard($user, $advisers),
            Role::Student => $this->studentDashboard($user, $term, $proposals),
            Role::Admin => $this->adminDashboard($term),
        };
    }

    private function chairDashboard(?AcademicTerm $term, AdviserRepositoryInterface $advisers): View
    {
        $termId = $term?->id;

        $queue = Proposal::query()
            ->with(['group.leader.user', 'group.program', 'specialization'])
            ->pending()
            ->when($termId !== null, fn ($q) => $q->forTerm($termId))
            ->orderBy('submitted_at')
            ->limit(6)
            ->get();

        $load = $advisers->loadBoard();

        $unassigned = CapstoneGroup::query()
            ->with(['leader.user', 'program', 'latestProposal'])
            ->when($termId !== null, fn ($q) => $q->forTerm($termId))
            ->whereNull('adviser_id')
            ->whereIn('status', ['forming', 'active'])
            ->orderBy('code')
            ->limit(5)
            ->get();

        return view('dashboard.chair', [
            'term' => $term,
            'queue' => $queue,
            'load' => $load,
            'unassigned' => $unassigned,
            'stats' => [
                'pending' => Proposal::query()->pending()
                    ->when($termId !== null, fn ($q) => $q->forTerm($termId))->count(),
                'approved' => Proposal::query()->where('status', ProposalStatus::Approved)
                    ->when($termId !== null, fn ($q) => $q->forTerm($termId))->count(),
                'unassigned' => CapstoneGroup::query()
                    ->when($termId !== null, fn ($q) => $q->forTerm($termId))
                    ->whereNull('adviser_id')
                    ->whereIn('status', ['forming', 'active'])->count(),
                'at_capacity' => $load->filter(fn (object $row) => (int) $row->slots_remaining <= 0)->count(),
            ],
        ]);
    }

    private function adviserDashboard($user, AdviserRepositoryInterface $advisers): View
    {
        $profile = $user->facultyProfile()->with(['specializations', 'department'])->first();

        $groups = $profile === null
            ? collect()
            : $profile->capstoneGroups()
                ->with(['leader.user', 'program', 'latestProposal.specialization'])
                ->whereIn('status', ['forming', 'active'])
                ->orderBy('code')
                ->get();

        $awaiting = $groups->filter(fn (CapstoneGroup $group) => in_array(
            $group->latestProposal?->status,
            [ProposalStatus::Submitted, ProposalStatus::UnderReview],
            true,
        ));

        $loadRow = $profile === null
            ? null
            : $advisers->loadBoard()->firstWhere('faculty_profile_id', $profile->id);

        return view('dashboard.adviser', [
            'profile' => $profile,
            'groups' => $groups,
            'awaiting' => $awaiting,
            'loadRow' => $loadRow,
        ]);
    }

    private function studentDashboard($user, ?AcademicTerm $term, ProposalRepositoryInterface $proposals): View
    {
        $profile = $user->studentProfile()->with('program')->first();

        $group = null;
        $proposal = null;
        $matches = collect();

        if ($profile !== null && $term !== null) {
            $group = CapstoneGroup::query()
                ->with(['adviser.user', 'latestProposal.specialization'])
                ->where('academic_term_id', $term->id)
                ->where('leader_student_id', $profile->id)
                ->first();

            $proposal = $group?->latestProposal;

            if ($proposal !== null) {
                $matches = $proposals->matchesFor($proposal->id)->take(3);
            }
        }

        return view('dashboard.student', [
            'term' => $term,
            'profile' => $profile,
            'group' => $group,
            'proposal' => $proposal,
            'matches' => $matches,
        ]);
    }

    private function adminDashboard(?AcademicTerm $term): View
    {
        $usersByRole = User::query()
            ->selectRaw('role, is_active, count(*) as count')
            ->groupBy('role', 'is_active')
            ->get()
            ->groupBy('role')
            ->map(function ($rows) {
                return [
                    'active' => (int) $rows->firstWhere('is_active', true)?->count ?? 0,
                    'inactive' => (int) $rows->firstWhere('is_active', false)?->count ?? 0,
                ];
            });

        $failedJobs = DB::table('failed_jobs')->count();
        $pendingProposals = Proposal::query()->pending()->count();

        $recentAudit = AuditLog::query()
            ->with('user:id,name,email')
            ->latest('created_at')
            ->limit(5)
            ->get();

        $backupFiles = collect(Storage::disk('backups')->files())
            ->filter(fn (string $file): bool => str_starts_with(basename($file), 'thesishub_'))
            ->values();

        $lastBackup = $backupFiles->isNotEmpty()
            ? $backupFiles
                ->map(fn (string $file): string => $file)
                ->sortByDesc(fn (string $file) => Storage::disk('backups')->lastModified($file))
                ->first()
            : null;

        return view('dashboard.admin', [
            'term' => $term,
            'usersByRole' => $usersByRole,
            'failedJobs' => $failedJobs,
            'pendingProposals' => $pendingProposals,
            'recentAudit' => $recentAudit,
            'lastBackup' => $lastBackup,
            'backupCount' => $backupFiles->count(),
        ]);
    }
}
