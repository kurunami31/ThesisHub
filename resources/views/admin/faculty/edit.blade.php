@extends('layouts.app')

@section('eyebrow', 'Administration / Faculty')
@section('title', 'Edit faculty: {{ $faculty->user->name }}')

@section('content')
<div class="card max-w-2xl">
    <header class="card__header">
        <h2 class="card__title">Edit faculty profile</h2>
    </header>

    <form method="POST" action="{{ route('admin.faculty.update', $faculty) }}" class="card__body space-y-6">
        @csrf
        @method('PUT')

        <div class="form-field">
            <label class="label">User account</label>
            <div class="input input--disabled">{{ $faculty->user->name }} ({{ $faculty->user->email }}) — {{ $faculty->user->role->label() }}</div>
            <p class="text-sm text-muted mt-1">User account cannot be changed here. Edit the user instead.</p>
        </div>

        @include('partials.form-field', [
            'name' => 'department_id',
            'type' => 'select',
            'label' => 'Department',
            'required' => true,
            'options' => $departments->mapWithKeys(fn($d) => [$d->id => $d->code . ' — ' . $d->name])->toArray(),
            'value' => old('department_id', $faculty->department_id),
        ])

        @include('partials.form-field', [
            'name' => 'employee_number',
            'label' => 'Employee number',
            'required' => true,
            'value' => old('employee_number', $faculty->employee_number),
            'maxlength' => 30,
        ])

        @include('partials.form-field', [
            'name' => 'academic_rank',
            'label' => 'Academic rank',
            'required' => true,
            'value' => old('academic_rank', $faculty->academic_rank),
            'maxlength' => 60,
        ])

        @include('partials.form-field', [
            'name' => 'max_advisees',
            'type' => 'number',
            'label' => 'Max advisees',
            'required' => true,
            'value' => old('max_advisees', $faculty->max_advisees),
            'min' => 1,
            'max' => 20,
        ])

        @include('partials.form-field', [
            'name' => 'specialization_ids[]',
            'type' => 'checkbox',
            'label' => 'Specializations',
            'options' => $specializations->mapWithKeys(fn($s) => [$s->id => $s->name . ' (' . $faculty->specializations->firstWhere('id', $s->id)?->pivot->proficiency ?? 1) . ')'])->toArray(),
            'value' => old('specialization_ids', $faculty->specializations->pluck('id')->toArray()),
        ])

        <div class="flex justify-end gap-3 pt-4 border-t">
            <a href="{{ route('admin.faculty.index') }}" class="btn btn--secondary">Cancel</a>
            <button type="submit" class="btn btn--primary">Save changes</button>
        </div>
    </form>
</div>
@endsection