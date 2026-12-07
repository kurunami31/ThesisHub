@extends('layouts.app')

@section('eyebrow', 'Administration / Faculty')
@section('title', 'Add faculty')

@section('content')
<div class="page-head">
    <div class="page-head__text">
        <h1>Add faculty</h1>
    </div>
</div>
<div class="card form-card">
    <header class="card__header">
        <h2 class="card__title">Profile details</h2>
    </header>

    <form method="POST" action="{{ route('admin.faculty.store') }}" class="card__body form-stack">
        @csrf

        @include('partials.form-field', [
            'name' => 'user_id',
            'type' => 'select',
            'label' => 'User account',
            'required' => true,
            'options' => $users->mapWithKeys(fn($u) => [$u->id => $u->name . ' (' . $u->email . ') — ' . $u->role->label()])->toArray(),
            'emptyOption' => 'Select user (must be adviser or chair role)',
            'help' => $users->isEmpty() ? 'No available users. Create an adviser/chair user first.' : null,
        ])

        <div class="form-grid">
            @include('partials.form-field', [
                'name' => 'department_id',
                'type' => 'select',
                'label' => 'Department',
                'required' => true,
                'options' => $departments->mapWithKeys(fn($d) => [$d->id => $d->code . ' — ' . $d->name])->toArray(),
                'emptyOption' => 'Select department',
            ])

            @include('partials.form-field', [
                'name' => 'max_advisees',
                'type' => 'number',
                'label' => 'Max advisees',
                'required' => true,
                'value' => old('max_advisees', 5),
                'min' => 1,
                'max' => 20,
            ])

            @include('partials.form-field', [
                'name' => 'employee_number',
                'label' => 'Employee number',
                'required' => true,
                'value' => old('employee_number'),
                'placeholder' => 'EMP-2025-001',
                'maxlength' => 30,
            ])

            @include('partials.form-field', [
                'name' => 'academic_rank',
                'label' => 'Academic rank',
                'required' => true,
                'value' => old('academic_rank'),
                'placeholder' => 'Assistant Professor',
                'maxlength' => 60,
            ])
        </div>

        @include('partials.form-field', [
            'name' => 'specialization_ids[]',
            'type' => 'checkbox',
            'label' => 'Specializations',
            'options' => $specializations->mapWithKeys(fn($s) => [$s->id => $s->name])->toArray(),
        ])

        <div class="form-footer">
            <a href="{{ route('admin.faculty.index') }}" class="btn btn--secondary">Cancel</a>
            <button type="submit" class="btn btn--primary">Create faculty</button>
        </div>
    </form>
</div>
@endsection
