<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDepartmentRequest;
use App\Http\Requests\Admin\StoreProgramRequest;
use App\Http\Requests\Admin\StoreSpecializationRequest;
use App\Http\Requests\Admin\UpdateDepartmentRequest;
use App\Http\Requests\Admin\UpdateProgramRequest;
use App\Http\Requests\Admin\UpdateSpecializationRequest;
use App\Models\Department;
use App\Models\Program;
use App\Models\Specialization;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReferenceController extends Controller
{
    public function index(): View
    {
        return view('admin.reference.index', [
            'departments' => Department::orderBy('code')->get(),
            'programs' => Program::with('department')->orderBy('code')->get(),
            'specializations' => Specialization::orderBy('name')->get(),
        ]);
    }

    public function storeDepartment(StoreDepartmentRequest $request): RedirectResponse
    {
        Department::create($request->validated());

        return redirect()->route('admin.reference.index')
            ->with('flash', ['type' => 'success', 'message' => 'Department created.']);
    }

    public function updateDepartment(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->validated());

        return redirect()->route('admin.reference.index')
            ->with('flash', ['type' => 'success', 'message' => 'Department updated.']);
    }

    public function destroyDepartment(Department $department): RedirectResponse
    {
        if ($department->programs()->exists() || $department->facultyProfiles()->exists()) {
            return back()->withErrors(['department' => 'Cannot delete a department that has programs or faculty.']);
        }

        $department->delete();

        return redirect()->route('admin.reference.index')
            ->with('flash', ['type' => 'success', 'message' => 'Department deleted.']);
    }

    public function storeProgram(StoreProgramRequest $request): RedirectResponse
    {
        Program::create($request->validated());

        return redirect()->route('admin.reference.index')
            ->with('flash', ['type' => 'success', 'message' => 'Program created.']);
    }

    public function updateProgram(UpdateProgramRequest $request, Program $program): RedirectResponse
    {
        $program->update($request->validated());

        return redirect()->route('admin.reference.index')
            ->with('flash', ['type' => 'success', 'message' => 'Program updated.']);
    }

    public function destroyProgram(Program $program): RedirectResponse
    {
        if ($program->studentProfiles()->exists()) {
            return back()->withErrors(['program' => 'Cannot delete a program that has students.']);
        }

        $program->delete();

        return redirect()->route('admin.reference.index')
            ->with('flash', ['type' => 'success', 'message' => 'Program deleted.']);
    }

    public function storeSpecialization(StoreSpecializationRequest $request): RedirectResponse
    {
        Specialization::create($request->validated());

        return redirect()->route('admin.reference.index')
            ->with('flash', ['type' => 'success', 'message' => 'Specialization created.']);
    }

    public function updateSpecialization(UpdateSpecializationRequest $request, Specialization $specialization): RedirectResponse
    {
        $specialization->update($request->validated());

        return redirect()->route('admin.reference.index')
            ->with('flash', ['type' => 'success', 'message' => 'Specialization updated.']);
    }

    public function destroySpecialization(Specialization $specialization): RedirectResponse
    {
        if ($specialization->facultyProfiles()->exists()) {
            return back()->withErrors(['specialization' => 'Cannot delete a specialization assigned to faculty.']);
        }

        $specialization->delete();

        return redirect()->route('admin.reference.index')
            ->with('flash', ['type' => 'success', 'message' => 'Specialization deleted.']);
    }
}
