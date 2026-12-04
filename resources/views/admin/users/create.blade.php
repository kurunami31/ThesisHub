@extends('layouts.app')

@section('eyebrow', 'Administration / Users')
@section('title', 'Add user')

@section('content')
<div class="card max-w-2xl">
    <header class="card__header">
        <h2 class="card__title">Create new user</h2>
    </header>

    <form method="POST" action="{{ route('admin.users.store') }}" class="card__body space-y-6">
        @csrf

        <div>
            <label for="name" class="label">Full name</label>
            <input type="text" id="name" name="name" class="input @error('name') input--error @enderror" required value="{{ old('name') }}">
            @error('name')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="label">Email</label>
            <input type="email" id="email" name="email" class="input @error('email') input--error @enderror" required value="{{ old('email') }}">
            @error('email')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="role" class="label">Role</label>
            <select id="role" name="role" class="input @error('role') input--error @enderror" required onchange="toggleFields(this.value)">
                <option value="">Select role</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                @endforeach
            </select>
            @error('role')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div id="password-field">
            <label for="password" class="label">Password <span class="text-muted">(leave blank to auto-generate)</span></label>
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
                        <option value="{{ $program->id }}">{{ $program->code }} — {{ $program->name }}</option>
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
                        <option value="{{ $dept->id }}">{{ $dept->code }} — {{ $dept->name }}</option>
                    @endforeach
                </select>
                @error('department_id')
                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="employee_number" class="label">Employee number</label>
                <input type="text" id="employee_number" name="employee_number" class="input @error('employee_number') input--error @enderror" value="{{ old('employee_number') }}">
                @error('employee_number')
                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="academic_rank" class="label">Academic rank</label>
                <input type="text" id="academic_rank" name="academic_rank" class="input @error('academic_rank') input--error @enderror" value="{{ old('academic_rank') }}">
                @error('academic_rank')
                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="max_advisees" class="label">Max advisees</label>
                <input type="number" id="max_advisees" name="max_advisees" class="input @error('max_advisees') input--error @enderror" value="{{ old('max_advisees', 5) }}" min="1" max="20">
                @error('max_advisees')
                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="label">Specializations</label>
                <div class="space-y-2">
                    @foreach (\App\Models\Specialization::orderBy('name')->get() as $spec)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="specialization_ids[]" value="{{ $spec->id }}" class="checkbox">
                            <span>{{ $spec->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t">
            <a href="{{ route('admin.users.index') }}" class="btn btn--secondary">Cancel</a>
            <button type="submit" class="btn btn--primary">Create user</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function toggleFields(role) {
    document.getElementById('student-fields').classList.toggle('hidden', role !== 'student');
    document.getElementById('faculty-fields').classList.toggle('hidden', !['adviser', 'chair'].includes(role));
}
</script>
@endpush