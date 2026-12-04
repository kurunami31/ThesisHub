@extends('layouts.app')

@section('eyebrow', 'Administration / Terms')
@section('title', 'Add term')

@section('content')
<div class="card max-w-xl">
    <header class="card__header">
        <h2 class="card__title">Create academic term</h2>
    </header>

    <form method="POST" action="{{ route('admin.terms.store') }}" class="card__body space-y-6">
        @csrf

        @include('partials.form-field', [
            'name' => 'school_year',
            'label' => 'School year',
            'required' => true,
            'value' => old('school_year'),
            'placeholder' => '2025-2026',
            'pattern' => '\d{4}-\d{4}',
            'help' => 'Format: YYYY-YYYY (e.g., 2025-2026)',
        ])

        @include('partials.form-field', [
            'name' => 'semester',
            'type' => 'select',
            'label' => 'Semester',
            'required' => true,
            'options' => ['1st' => '1st Semester', '2nd' => '2nd Semester', 'summer' => 'Summer'],
            'emptyOption' => 'Select semester',
        ])

        <fieldset class="form-field form-field--grouped">
            <legend class="label">Term dates</legend>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @include('partials.form-field', [
                    'name' => 'starts_on',
                    'type' => 'date',
                    'label' => 'Start date',
                    'required' => true,
                    'value' => old('starts_on'),
                ])
                @include('partials.form-field', [
                    'name' => 'ends_on',
                    'type' => 'date',
                    'label' => 'End date',
                    'required' => true,
                    'value' => old('ends_on'),
                ])
            </div>
        </fieldset>

        <fieldset class="form-field form-field--grouped border rounded p-4">
            <legend class="text-sm font-medium mb-4">Submission window (optional)</legend>
            <p class="text-sm text-muted mb-4">When set, students can only submit proposals within this window.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @include('partials.form-field', [
                    'name' => 'submission_opens_at',
                    'type' => 'datetime-local',
                    'label' => 'Opens at',
                    'value' => old('submission_opens_at'),
                ])
                @include('partials.form-field', [
                    'name' => 'submission_closes_at',
                    'type' => 'datetime-local',
                    'label' => 'Closes at',
                    'value' => old('submission_closes_at'),
                ])
            </div>
        </fieldset>

        @include('partials.form-field', [
            'name' => 'is_active',
            'type' => 'checkbox',
            'label' => 'Set as active term',
            'value' => old('is_active'),
        ])

        <div class="flex justify-end gap-3 pt-4 border-t">
            <a href="{{ route('admin.terms.index') }}" class="btn btn--secondary">Cancel</a>
            <button type="submit" class="btn btn--primary">Create term</button>
        </div>
    </form>
</div>
@endsection