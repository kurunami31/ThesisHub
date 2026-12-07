@extends('layouts.app')

@section('eyebrow', 'Administration / Users')
@section('title', 'Edit user: '.$user->name)

@section('content')
<div class="page-head">
    <div class="page-head__text">
        <h1>Edit user</h1>
    </div>
</div>
<div class="card form-card">
    <header class="card__header">
        <h2 class="card__title">User details</h2>
    </header>

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card__body form-stack">
        @csrf
        @method('PUT')

        <div class="form-grid">
            @include('partials.form-field', [
                'name' => 'name',
                'label' => 'Full name',
                'required' => true,
                'value' => old('name', $user->name),
            ])

            @include('partials.form-field', [
                'name' => 'email',
                'type' => 'email',
                'label' => 'Email',
                'required' => true,
                'value' => old('email', $user->email),
            ])

            @include('partials.form-field', [
                'name' => 'role',
                'type' => 'select',
                'label' => 'Role',
                'required' => true,
                'options' => collect($roles)->mapWithKeys(fn($r) => [$r->value => $r->label()])->toArray(),
                'value' => old('role', $user->role->value),
            ])

            @include('partials.form-field', [
                'name' => 'password',
                'type' => 'password',
                'label' => 'New password',
                'help' => 'Leave blank to keep current. Minimum 8 characters.',
                'autocomplete' => 'new-password',
            ])
        </div>

        @include('partials.form-field', [
            'name' => 'is_active',
            'type' => 'checkbox',
            'label' => 'Active',
            'value' => old('is_active', $user->is_active),
        ])

        <div id="student-fields" class="form-section hidden">
            <h3 class="form-section__title">Student details</h3>

            <div class="form-grid">
                @include('partials.form-field', [
                    'name' => 'program_id',
                    'type' => 'select',
                    'label' => 'Program',
                    'options' => $programs->mapWithKeys(fn($p) => [$p->id => $p->code . ' — ' . $p->name])->toArray(),
                    'emptyOption' => 'Select program',
                    'value' => old('program_id', $user->studentProfile?->program_id),
                    'classes' => 'form-field--full',
                ])
            </div>
        </div>

        <div id="faculty-fields" class="form-section hidden">
            <h3 class="form-section__title">Faculty details</h3>

            <div class="form-grid">
                @include('partials.form-field', [
                    'name' => 'department_id',
                    'type' => 'select',
                    'label' => 'Department',
                    'options' => $departments->mapWithKeys(fn($d) => [$d->id => $d->code . ' — ' . $d->name])->toArray(),
                    'emptyOption' => 'Select department',
                    'value' => old('department_id', $user->facultyProfile?->department_id),
                ])

                @include('partials.form-field', [
                    'name' => 'max_advisees',
                    'type' => 'number',
                    'label' => 'Max advisees',
                    'value' => old('max_advisees', $user->facultyProfile?->max_advisees ?? 5),
                    'min' => 1,
                    'max' => 20,
                ])

                @include('partials.form-field', [
                    'name' => 'employee_number',
                    'label' => 'Employee number',
                    'value' => old('employee_number', $user->facultyProfile?->employee_number),
                ])

                @include('partials.form-field', [
                    'name' => 'academic_rank',
                    'label' => 'Academic rank',
                    'value' => old('academic_rank', $user->facultyProfile?->academic_rank),
                ])
            </div>

            @include('partials.form-field', [
                'name' => 'specialization_ids[]',
                'type' => 'checkbox',
                'label' => 'Specializations',
                'options' => \App\Models\Specialization::orderBy('name')->get()->mapWithKeys(fn($s) => [$s->id => $s->name])->toArray(),
                'value' => old('specialization_ids', $user->facultyProfile?->specializations->pluck('id')->toArray() ?? []),
            ])
        </div>

        <div id="chair-warning" class="alert alert--warning hidden">
            <p class="text-sm">This user is a Chair with active adviser assignments. Changing their role will remove their authority over those assignments.</p>
            @include('partials.form-field', [
                'name' => 'confirm_chair_demotion',
                'type' => 'checkbox',
                'label' => 'I understand and confirm',
                'value' => old('confirm_chair_demotion'),
            ])
        </div>

        <div class="form-footer">
            <a href="{{ route('admin.users.index') }}" class="btn btn--secondary">Cancel</a>
            <button type="submit" class="btn btn--primary">Save changes</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
document.getElementById('role')?.addEventListener('change', (event) => {
    toggleFields(event.target.value);
});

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
