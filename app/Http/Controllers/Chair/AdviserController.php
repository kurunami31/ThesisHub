<?php

namespace App\Http\Controllers\Chair;

use App\Exceptions\AdviserAtCapacityException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Chair\AssignAdviserRequest;
use App\Models\AcademicTerm;
use App\Models\CapstoneGroup;
use App\Models\FacultyProfile;
use App\Repositories\Contracts\AdviserRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdviserController extends Controller
{
    public function __construct(
        private readonly AdviserRepositoryInterface $advisers,
    ) {}

    public function index(): View
    {
        $term = AcademicTerm::active()->first();

        $unassigned = CapstoneGroup::query()
            ->with(['leader.user', 'program', 'latestProposal.specialization'])
            ->when($term !== null, fn ($query) => $query->forTerm($term->id))
            ->whereNull('adviser_id')
            ->whereIn('status', ['forming', 'active'])
            ->orderBy('code')
            ->get();

        return view('chair.advisers.index', [
            'term' => $term,
            'load' => $this->advisers->loadBoard(),
            'unassigned' => $unassigned,
            'faculty' => FacultyProfile::with(['user', 'specializations'])->get()
                ->sortBy(fn (FacultyProfile $profile) => $profile->user->name)
                ->values(),
        ]);
    }

    public function assign(AssignAdviserRequest $request, CapstoneGroup $group): RedirectResponse
    {
        $adviser = FacultyProfile::with('user')->findOrFail($request->integer('faculty_profile_id'));

        try {
            $this->advisers->assign(
                $group,
                $adviser,
                $request->user()->id,
                $request->string('reason')->toString() ?: 'Assigned by the department chair.',
                $request->boolean('is_override'),
            );
        } catch (AdviserAtCapacityException $exception) {
            return back()
                ->withErrors(['faculty_profile_id' => $exception->getMessage()])
                ->withInput();
        }

        return back()->with(
            'status',
            "{$group->code} assigned to {$adviser->user->name}.",
        );
    }

    public function unassign(CapstoneGroup $group): RedirectResponse
    {
        Gate::authorize('assignAdviser', $group);

        $this->advisers->unassign($group, request()->user()->id, 'Removed by the department chair.');

        return back()->with('status', "{$group->code} no longer has an adviser.");
    }
}
