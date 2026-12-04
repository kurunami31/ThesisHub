@extends('layouts.app')

@section('eyebrow', 'Administration / Faculty')
@section('title', 'Add faculty')

@section('content')
<div class="card max-w-2xl">
    <header class="card__header">
        <h2 class="card__title">Create faculty profile</h2>
    </header>

    <form method="POST" action="{{ route('admin.faculty.store') }}" class="card__body space-y-6">
        @csrf

        <div>
            <label for="user_id" class="label">User account</label>
            <select id="user_id" name="user_id" class="input @error('user_id') input--error @enderror" required>
                <option value="">Select user (must be adviser or chair role)</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }}) — {{ $user->role->label() }}</option>
                @endforeach
            </select>
            @error('user_id')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
            @if ($users->isEmpty())
                <p class="text-sm text-muted mt-1">No available users. Create an adviser/chair user first.</p>
            @endif
        </div>

        <div>
            <label for="department_id" class="label">Department</label>
            <select id="department_id" name="department_id" class="input @error('department_id') input--error @enderror" required>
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
            <input type="text" id="employee_number" name="employee_number" class="input @error('employee_number') input--error @enderror" required value="{{ old('employee_number') }}" maxlength="30">
            @error('employee_number')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="academic_rank" class="label">Academic rank</label>
            <input type="text" id="academic_rank" name="academic_rank" class="input @error('academic_rank') input--error @enderror" required value="{{ old('academic_rank') }}" maxlength="60">
            @error('academic_rank')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="max_advisees" class="label">Max advisees</label>
            <input type="number" id="max_advisees" name="max_advisees" class="input @error('max_advisees') input--error @enderror" required value="{{ old('max_advisees', 5) }}" min="1" max="20">
            @error('max_advisees')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="label">Specializations</label>
            <div class="space-y-2">
                @foreach ($specializations as $spec)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="specialization_ids[]" value="{{ $spec->id }}" class="checkbox">
                        <span>{{ $spec->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t">
            <a href="{{ route('admin.faculty.index') }}" class="btn btn--secondary">Cancel</a>
            <button type="submit" class="btn btn--primary">Create faculty</button>
        </div>
    </form>
</div>
@endsection