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

        <div>
            <label class="label">User account</label>
            <div class="input input--disabled">{{ $faculty->user->name }} ({{ $faculty->user->email }}) — {{ $faculty->user->role->label() }}</div>
            <p class="text-sm text-muted mt-1">User account cannot be changed here. Edit the user instead.</p>
        </div>

        <div>
            <label for="department_id" class="label">Department</label>
            <select id="department_id" name="department_id" class="input @error('department_id') input--error @enderror" required>
                @foreach ($departments as $dept)
                    <option value="{{ $dept->id }}" {{ old('department_id', $faculty->department_id) === $dept->id ? 'selected' : '' }}>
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
            <input type="text" id="employee_number" name="employee_number" class="input @error('employee_number') input--error @enderror" required value="{{ old('employee_number', $faculty->employee_number) }}" maxlength="30">
            @error('employee_number')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="academic_rank" class="label">Academic rank</label>
            <input type="text" id="academic_rank" name="academic_rank" class="input @error('academic_rank') input--error @enderror" required value="{{ old('academic_rank', $faculty->academic_rank) }}" maxlength="60">
            @error('academic_rank')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="max_advisees" class="label">Max advisees</label>
            <input type="number" id="max_advisees" name="max_advisees" class="input @error('max_advisees') input--error @enderror" required value="{{ old('max_advisees', $faculty->max_advisees) }}" min="1" max="20">
            @error('max_advisees')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="label">Specializations</label>
            <div class="space-y-2">
                @foreach ($specializations as $spec)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="specialization_ids[]" value="{{ $spec->id }}"
                            class="checkbox"
                            {{ $faculty->specializations->contains('id', $spec->id) ? 'checked' : '' }}>
                        <span>{{ $spec->name }} ({{ $faculty->specializations->firstWhere('id', $spec->id)?->pivot->proficiency ?? 1 }})</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t">
            <a href="{{ route('admin.faculty.index') }}" class="btn btn--secondary">Cancel</a>
            <button type="submit" class="btn btn--primary">Save changes</button>
        </div>
    </form>
</div>
@endsection