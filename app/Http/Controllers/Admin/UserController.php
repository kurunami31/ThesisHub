<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\AdviserAssignment;
use App\Models\Department;
use App\Models\Program;
use App\Models\Session;
use App\Models\User;
use App\Services\Admin\UserProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Admin user management.
 *
 * Guards enforced here + UserPolicy:
 * - No self-deactivation
 * - No self-demotion
 * - Cannot remove last active admin
 * - Cannot demote chair with live assignments without confirmation
 */
class UserController extends Controller
{
    public function __construct(
        private UserProvisioner $provisioner,
    ) {}

    public function index(Request $request): View
    {
        $query = User::query()->with(['studentProfile.program', 'facultyProfile.department']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $users = $query->orderBy('role')->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::cases(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'departments' => Department::orderBy('code')->get(),
            'programs' => Program::orderBy('code')->get(),
            'roles' => Role::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $password = $data['password'] ?? \Str::random(12);

        $user = $this->provisioner->create(
            name: $data['name'],
            email: $data['email'],
            role: $data['role'],
            password: $password,
            programId: $data['program_id'] ?? null,
            departmentId: $data['department_id'] ?? null,
            employeeNumber: $data['employee_number'] ?? null,
            academicRank: $data['academic_rank'] ?? null,
            maxAdvisees: $data['max_advisees'] ?? 5,
            specializationIds: $data['specialization_ids'] ?? [],
        );

        $message = 'User created.';
        if (! $request->filled('password')) {
            $message .= " Temporary password: <strong>{$password}</strong> (shown once).";
        }

        return redirect()->route('admin.users.index')
            ->with('flash', ['type' => 'success', 'html' => $message]);
    }

    public function edit(User $user): View
    {
        $user->load('studentProfile.program', 'facultyProfile.department');

        return view('admin.users.edit', [
            'user' => $user,
            'departments' => Department::orderBy('code')->get(),
            'programs' => Program::orderBy('code')->get(),
            'roles' => Role::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        // Self-protection
        if ($user->id === $currentUser->id) {
            if ($request->filled('is_active') && ! $request->boolean('is_active')) {
                return back()->withErrors(['is_active' => 'You cannot deactivate your own account.']);
            }
            if ($request->filled('role') && $request->role !== $user->role->value) {
                return back()->withErrors(['role' => 'You cannot change your own role.']);
            }
        }

        // Last admin protection
        if ($user->isAdmin() && $request->filled('is_active') && ! $request->boolean('is_active')) {
            $activeAdmins = User::where('role', 'admin')->where('is_active', true)->count();
            if ($activeAdmins <= 1) {
                return back()->withErrors(['is_active' => 'Cannot deactivate the last active administrator.']);
            }
        }

        // Chair demotion guard
        if ($user->isChair() && $request->filled('role') && $request->role !== 'chair') {
            $hasAssignments = AdviserAssignment::query()
                ->where('assigned_by', $user->id)
                ->whereNull('ended_at')
                ->exists();

            if ($hasAssignments && ! $request->boolean('confirm_chair_demotion')) {
                return back()->withErrors([
                    'confirm_chair_demotion' => 'This chair has active adviser assignments. Confirm to proceed.',
                ]);
            }
        }

        $data = $request->validated();
        $user->fill($data);

        if ($request->filled('password')) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        // Sync student profile
        if ($user->isStudent()) {
            $user->studentProfile()->updateOrCreate(
                ['user_id' => $user->id],
                ['program_id' => $data['program_id'] ?? null]
            );
        } else {
            $user->studentProfile()?->delete();
        }

        // Sync faculty profile
        if ($user->isAdviser() || $user->isChair()) {
            $profile = $user->facultyProfile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'department_id' => $data['department_id'],
                    'employee_number' => $data['employee_number'],
                    'academic_rank' => $data['academic_rank'],
                    'max_advisees' => $data['max_advisees'] ?? 5,
                ]
            );

            if (! empty($data['specialization_ids'])) {
                $proficiency = [];
                foreach ($data['specialization_ids'] as $index => $specId) {
                    $proficiency[$specId] = ['proficiency' => $index === 0 ? 5 : 3];
                }
                $profile->specializations()->sync($proficiency);
            }
        } else {
            $user->facultyProfile()?->delete();
        }

        return redirect()->route('admin.users.index')
            ->with('flash', ['type' => 'success', 'message' => 'User updated.']);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $currentUser = $request->user();

        if ($user->id === $currentUser->id) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        if ($user->isAdmin()) {
            $activeAdmins = User::where('role', 'admin')->where('is_active', true)->count();
            if ($activeAdmins <= 1) {
                return back()->withErrors(['user' => 'Cannot delete the last active administrator.']);
            }
        }

        // Deactivate instead of delete to preserve audit trail
        $user->update(['is_active' => false]);

        // Revoke all sessions and tokens
        Session::where('user_id', $user->id)->delete();
        PersonalAccessToken::where('tokenable_id', $user->id)->delete();

        return redirect()->route('admin.users.index')
            ->with('flash', ['type' => 'success', 'message' => 'User deactivated and sessions revoked.']);
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $tempPassword = \Str::random(12);
        $user->update(['password' => Hash::make($tempPassword)]);

        // Revoke existing tokens so they must sign in fresh
        PersonalAccessToken::where('tokenable_id', $user->id)->delete();

        return back()->with('flash', [
            'type' => 'warning',
            'html' => "Password reset. New temporary password: <strong>{$tempPassword}</strong> (shown once).",
        ]);
    }
}
