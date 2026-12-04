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

        @include('partials.form-field', [
            'name' => 'name',
            'label' => 'Full name',
            'required' => true,
            'value' => old('name'),
            'placeholder' => 'Juan Dela Cruz',
        ])

        @include('partials.form-field', [
            'name' => 'email',
            'type' => 'email',
            'label' => 'Email',
            'required' => true,
            'value' => old('email'),
            'placeholder' => 'user@university.edu',
        ])

        @include('partials.form-field', [
            'name' => 'role',
            'type' => 'select',
            'label' => 'Role',
            'required' => true,
            'options' => $roles->mapWithKeys(fn($r) => [$r->value => $r->label()])->toArray(),
            'emptyOption' => 'Select role',
        ])

        @include('partials.form-field', [
            'name' => 'password',
            'type' => 'password',
            'label' => 'Password',
            'help' => 'Leave blank to auto-generate. Minimum 8 characters.',
            'autocomplete' => 'new-password',
        ])

        <div id="student-fields" class="hidden space-y-6">
            <h3 class="text-lg font-medium">Student details</h3>

            @include('partials.form-field', [
                'name' => 'program_id',
                'type' => 'select',
                'label' => 'Program',
                'options' => $programs->mapWithKeys(fn($p) => [$p->id => $p->code . ' — ' . $p->name])->toArray(),
                'emptyOption' => 'Select program',
            ])
        </div>

        <div id="faculty-fields" class="hidden space-y-6">
            <h3 class="text-lg font-medium">Faculty details</h3>

            @include('partials.form-field', [
                'name' => 'department_id',
                'type' => 'select',
                'label' => 'Department',
                'options' => $departments->mapWithKeys(fn($d) => [$d->id => $d->code . ' — ' . $d->name])->toArray(),
                'emptyOption' => 'Select department',
            ])

            @include('partials.form-field', [
                'name' => 'employee_number',
                'label' => 'Employee number',
                'placeholder' => 'EMP-2025-001',
            ])

            @include('partials.form-field', [
                'name' => 'academic_rank',
                'label' => 'Academic rank',
                'placeholder' => 'Assistant Professor',
            ])

            @include('partials.form-field', [
                'name' => 'max_advisees',
                'type' => 'number',
                'label' => 'Max advisees',
                'value' => old('max_advisees', 5),
                'min' => 1,
                'max' => 20,
            ])

            @include('partials.form-field', [
                'name' => 'specialization_ids[]',
                'type' => 'checkbox',
                'label' => 'Specializations',
                'options' => \App\Models\Specialization::orderBy('name')->get()->mapWithKeys(fn($s) => [$s->id => $s->name])->toArray(),
            ])
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t">
            <a href="{{ route('admin.users.index') }}" class="btn btn--secondary">Cancel</a>
            <button type="submit" class="btn btn--primary">Create user</button>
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
    document.getElementById('student-fields').classList.toggle('hidden', role !== 'student');
    document.getElementById('faculty-fields').classList.toggle('hidden', !['adviser', 'chair'].includes(role));
}
</script>
@endpush