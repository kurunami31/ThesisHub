<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFacultyRequest;
use App\Http\Requests\Admin\UpdateFacultyRequest;
use App\Models\Department;
use App\Models\FacultyProfile;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FacultyController extends Controller
{
    public function index(): View
    {
        $faculty = FacultyProfile::with(['user', 'department', 'specializations'])
            ->orderBy('employee_number')
            ->paginate(25);

        return view('admin.faculty.index', [
            'faculty' => $faculty,
            'departments' => Department::orderBy('code')->get(),
            'specializations' => Specialization::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.faculty.create', [
            'users' => User::where('role', 'in', ['adviser', 'chair'])
                ->where('is_active', true)
                ->whereDoesntHave('facultyProfile')
                ->orderBy('name')
                ->get(),
            'departments' => Department::orderBy('code')->get(),
            'specializations' => Specialization::orderBy('name')->get(),
        ]);
    }

    public function store(StoreFacultyRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $specializationIds = $data['specialization_ids'] ?? [];
        unset($data['specialization_ids']);

        $profile = FacultyProfile::create($data);

        if (! empty($specializationIds)) {
            $sync = [];
            foreach ($specializationIds as $index => $specId) {
                $sync[$specId] = ['proficiency' => $index === 0 ? 5 : 3];
            }
            $profile->specializations()->sync($sync);
        }

        return redirect()->route('admin.faculty.index')
            ->with('flash', ['type' => 'success', 'message' => 'Faculty profile created.']);
    }

    public function edit(FacultyProfile $faculty): View
    {
        $faculty->load(['user', 'department', 'specializations']);

        return view('admin.faculty.edit', [
            'faculty' => $faculty,
            'departments' => Department::orderBy('code')->get(),
            'specializations' => Specialization::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateFacultyRequest $request, FacultyProfile $faculty): RedirectResponse
    {
        $data = $request->validated();
        $specializationIds = $data['specialization_ids'] ?? [];
        unset($data['specialization_ids']);

        $faculty->update($data);

        if (! empty($specializationIds)) {
            $sync = [];
            foreach ($specializationIds as $index => $specId) {
                $sync[$specId] = ['proficiency' => $index === 0 ? 5 : 3];
            }
            $faculty->specializations()->sync($sync);
        } else {
            $faculty->specializations()->detach();
        }

        return redirect()->route('admin.faculty.index')
            ->with('flash', ['type' => 'success', 'message' => 'Faculty profile updated.']);
    }

    public function destroy(FacultyProfile $faculty): RedirectResponse
    {
        if ($faculty->capstoneGroups()->whereIn('status', ['forming', 'active'])->exists()) {
            return back()->withErrors(['faculty' => 'Cannot delete a faculty profile with active groups.']);
        }

        $faculty->delete();

        return redirect()->route('admin.faculty.index')
            ->with('flash', ['type' => 'success', 'message' => 'Faculty profile deleted.']);
    }

    public function attachSpecialization(Request $request, FacultyProfile $faculty): RedirectResponse
    {
        $request->validate([
            'specialization_id' => 'required|exists:specializations,id',
            'proficiency' => 'required|integer|between:1,5',
        ]);

        $faculty->specializations()->syncWithoutDetaching([
            $request->specialization_id => ['proficiency' => $request->proficiency],
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Specialization attached.']);
    }

    public function detachSpecialization(FacultyProfile $faculty, Specialization $specialization): RedirectResponse
    {
        $faculty->specializations()->detach($specialization);

        return back()->with('flash', ['type' => 'success', 'message' => 'Specialization removed.']);
    }
}
