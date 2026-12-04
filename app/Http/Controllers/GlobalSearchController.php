<?php

namespace App\Http\Controllers;

use App\Enums\ProposalStatus;
use App\Models\AcademicTerm;
use App\Models\FacultyProfile;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Type-ahead search for the command palette.
 *
 * Each role can only reach records it already has permission to browse, so the
 * scope is decided here rather than by the browser. A student never sees
 * another group's proposal, an adviser only sees their own advisees, the chair
 * sees the department, and the admin sees accounts and reference data.
 */
class GlobalSearchController extends Controller
{
    private const LIMIT = 7;

    public function __invoke(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 2) {
            return response()->json(['results' => []]);
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query).'%';
        $user = $request->user();

        $results = $user->isAdmin()
            ? $this->adminResults($like)
            : $this->academicResults($user, $like);

        return response()->json([
            'query' => $query,
            'results' => $results->take(self::LIMIT)->values(),
        ]);
    }

    /**
     * @return Collection<int, array<string, string>>
     */
    private function academicResults(User $user, string $like)
    {
        $proposals = Proposal::query()
            ->with(['group:id,code,program_id,adviser_id,leader_student_id', 'group.program:id,code', 'specialization:id,name'])
            ->when($user->isAdviser(), function (Builder $query) use ($user): void {
                $profileId = $user->facultyProfile?->id;

                $query->whereHas('group', fn (Builder $group) => $group->where('adviser_id', $profileId));
            })
            ->when($user->isStudent(), function (Builder $query) use ($user): void {
                $studentId = $user->studentProfile?->id;

                $query->whereHas('group', function (Builder $group) use ($studentId): void {
                    $group->where('leader_student_id', $studentId)
                        ->orWhereHas('members', fn (Builder $members) => $members->where('student_profile_id', $studentId));
                });
            })
            ->where(function (Builder $query) use ($like): void {
                $query->where('title', 'like', $like)
                    ->orWhereHas('group', fn (Builder $group) => $group->where('code', 'like', $like));
            })
            ->orderByDesc('submitted_at')
            ->orderByDesc('updated_at')
            ->limit(self::LIMIT)
            ->get();

        $results = $proposals->map(function (Proposal $proposal) use ($user): array {
            $url = match (true) {
                $user->isChair() => route('chair.proposals.show', $proposal),
                $user->isAdviser() => route('adviser.proposals.show', $proposal),
                default => route('student.proposal.show'),
            };

            return [
                'label' => $proposal->title,
                'meta' => implode(' · ', array_filter([
                    $proposal->group?->code,
                    $proposal->group?->program?->code,
                    $proposal->status instanceof ProposalStatus ? $proposal->status->label() : null,
                ])),
                'url' => $url,
                'type' => 'Proposal',
                'icon' => 'document',
            ];
        });

        if ($user->isChair()) {
            $advisers = FacultyProfile::query()
                ->with('user:id,name,email')
                ->whereHas('user', fn (Builder $query) => $query->where('name', 'like', $like))
                ->limit(3)
                ->get()
                ->map(fn (FacultyProfile $faculty): array => [
                    'label' => $faculty->user?->name ?? 'Faculty member',
                    'meta' => trim(($faculty->academic_rank ?? 'Faculty').' · adviser load'),
                    'url' => route('chair.advisers.index'),
                    'type' => 'Adviser',
                    'icon' => 'user-check',
                ]);

            $results = $results->concat($advisers);
        }

        return $results;
    }

    /**
     * @return Collection<int, array<string, string>>
     */
    private function adminResults(string $like)
    {
        $users = User::query()
            ->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like))
            ->orderBy('name')
            ->limit(4)
            ->get()
            ->map(fn (User $account): array => [
                'label' => $account->name,
                'meta' => $account->email.' · '.$account->role->label(),
                'url' => route('admin.users.index', ['search' => $account->name]),
                'type' => 'User',
                'icon' => 'user',
            ]);

        $faculty = FacultyProfile::query()
            ->with('user:id,name,email')
            ->whereHas('user', fn (Builder $query) => $query->where('name', 'like', $like))
            ->limit(2)
            ->get()
            ->map(fn (FacultyProfile $profile): array => [
                'label' => $profile->user?->name ?? 'Faculty member',
                'meta' => ($profile->academic_rank ?? 'Faculty').' · faculty profile',
                'url' => route('admin.faculty.index'),
                'type' => 'Faculty',
                'icon' => 'users',
            ]);

        $terms = AcademicTerm::query()
            ->where(fn (Builder $query) => $query
                ->where('school_year', 'like', $like)
                ->orWhere('semester', 'like', $like))
            ->orderByDesc('starts_on')
            ->limit(2)
            ->get()
            ->map(fn (AcademicTerm $term): array => [
                'label' => $term->label(),
                'meta' => $term->is_active ? 'Active term' : 'Academic term',
                'url' => route('admin.terms.index'),
                'type' => 'Term',
                'icon' => 'calendar',
            ]);

        return $users->concat($faculty)->concat($terms);
    }
}
