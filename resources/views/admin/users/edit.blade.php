@extends('layouts.app')

@section('eyebrow', 'Administration / Users')
@section('title', 'Edit user: {{ $user->name }}')

@section('content')
<div class="card max-w-2xl">
    <header class="card__header">
        <h2 class="card__title">Edit user</h2>
    </header>

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card__body space-y-6">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="label">Full name</label>
            <input type="text" id="name" name="name" class="input @error('name') input--error @enderror" required value="{{ old('name', $user->name) }}">
            @error('name')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="label">Email</label>
            <input type="email" id="email" name="email" class="input @error('email') input--error @enderror" required value="{{ old('email', $user->email) }}">
            @error('email')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="role" class="label">Role</label>
            <select id="role" name="role" class="input @error('role') input--error @enderror" required onchange="toggleFields(this.value)">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" {{ old('role', $user->role->value) === $role->value ? 'selected' : '' }}>
                        {{ $role->label() }}
                    </option>
                @endforeach
            </select>
            @error('role')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="label flex items-center gap-2">
                <input type="checkbox" name="is_active" class="checkbox" {{ old('is_active', $user->is_active) ? 'checked' : '' }}>
                <span>Active</span>
            </label>
            @error('is_active')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div id="password-field">
            <label for="password" class="label">New password <span class="text-muted">(leave blank to keep current)</span></label>
            <input type="password" id="password" name="password" class="input @error('password') input--error @enderror" autocomplete="new-password">
            @error('password')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
            <p class="text-sm text-muted mt-1">Minimum 8 characters.</p>
        </div>

        <div id="student-fields" class="hidden space-y-4">
            <h3 class="text-lg font-medium">Student details</h3>
            <div>
                <label for="program_id" class="label">Program</label>
                <select id="program_id" name="program_id" class="input @error('program_id') input--error @enderror">
                    <option value="">Select program</option>
                    @foreach ($programs as $program)
                        <option value="{{ $program->id }}" {{ old('program_id', $user->studentProfile?->program_id) === $program->id ? 'selected' : '' }}>
                            {{ $program->code }} — {{ $program->name }}
                        </option>
                    @endforeach
                </select>
                @error('program_id')
                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div id="faculty-fields" class="hidden space-y-4">
            <h3 class="text-lg font-medium">Faculty details</h3>
            <div>
                <label for="department_id" class="label">Department</label>
                <select id="department_id" name="department_id" class="input @error('department_id') input--error @enderror">
                    <option value="">Select department</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" {{ old('department_id', $user->facultyProfile?->department_id) === $dept->id ? 'selected' : '' }}>
                            {{ $dept->code }} — {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
                @error('department_id')
                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="employee_number" class="label">Employee number</label>
                <input type="text" id="employee_number" name="employee_number" class="input @error('employee_number') input--error @enderror" value="{{ old('employee_number', $user->facultyProfile?->employee_number) }}">
                @error('employee_number')
                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="academic_rank" class="label">Academic rank</label>
                <input type="text" id="academic_rank" name="academic_rank" class="input @error('academic_rank') input--error @enderror" value="{{ old('academic_rank', $user->facultyProfile?->academic_rank) }}">
                @error('academic_rank')
                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="max_advisees" class="label">Max advisees</label>
                <input type="number" id="max_advisees" name="max_advisees" class="input @error('max_advisees') input--error @enderror" value="{{ old('max_advisees', $user->facultyProfile?->max_advisees ?? 5) }}" min="1" max="20">
                @error('max_advisees')
                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="label">Specializations</label>
                <div class="space-y-2">
                    @foreach (\App\Models\Specialization::orderBy('name')->get() as $spec)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="specialization_ids[]" value="{{ $spec->id }}"
                                class="checkbox"
                                {{ in_array($spec->id, old('specialization_ids', $user->facultyProfile?->specializations->pluck('id')->toArray() ?? [])) ? 'checked' : '' }}>
                            <span>{{ $spec->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div id="chair-warning" class="hidden p-3 bg-warning/10 border border-warning rounded">
            <p class="text-sm">This user is a Chair with active adviser assignments. Changing their role will remove their authority over those assignments.</p>
            <label class="label flex items-center gap-2 mt-2">
                <input type="checkbox" name="confirm_chair_demotion" class="checkbox">
                <span>I understand and confirm</span>
            </label>
            @error('confirm_chair_demotion')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t">
            <a href="{{ route('admin.users.index') }}" class="btn btn--secondary">Cancel</a>
            <button type="submit" class="btn btn--primary">Save changes</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function toggleFields(role) {
    const studentFields = document.getElementById('student-fields');
    const facultyFields = document.getElementById('faculty-fields');
    const chairWarning = document.getElementById('chair-warning');

    studentFields.classList.toggle('hidden', role !== 'student');
    facultyFields.classList.toggle('hidden', !['adviser', 'chair'].includes(role));

    // Show warning if demoting a chair
    const currentRole = '{{ $user->role->value }}';
    chairWarning.classList.toggle('hidden', currentRole !== 'chair' || ['adviser', 'chair'].includes(role));
}

// Initialize on load
document.addEventListener('DOMContentLoaded', () => {
    const roleSelect = document.getElementById('role');
    toggleFields(roleSelect.value);
});
</script>
@endpush