@extends('layouts.app')

@section('eyebrow', 'Administration / Terms')
@section('title', 'Edit term: {{ $term->school_year }} {{ $term->semester }}')

@section('content')
<div class="card max-w-xl">
    <header class="card__header">
        <h2 class="card__title">Edit academic term</h2>
    </header>

    <form method="POST" action="{{ route('admin.terms.update', $term) }}" class="card__body space-y-6">
        @csrf
        @method('PUT')

        <div>
            <label for="school_year" class="label">School year</label>
            <input type="text" id="school_year" name="school_year" class="input @error('school_year') input--error @enderror"
                required value="{{ old('school_year', $term->school_year) }}" placeholder="2025-2026" pattern="\d{4}-\d{4}">
            @error('school_year')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
            <p class="text-sm text-muted mt-1">Format: YYYY-YYYY (e.g., 2025-2026)</p>
        </div>

        <div>
            <label for="semester" class="label">Semester</label>
            <select id="semester" name="semester" class="input @error('semester') input--error @enderror" required>
                <option value="1st" {{ old('semester', $term->semester) === '1st' ? 'selected' : '' }}>1st Semester</option>
                <option value="2nd" {{ old('semester', $term->semester) === '2nd' ? 'selected' : '' }}>2nd Semester</option>
                <option value="summer" {{ old('semester', $term->semester) === 'summer' ? 'selected' : '' }}>Summer</option>
            </select>
            @error('semester')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="starts_on" class="label">Start date</label>
                <input type="date" id="starts_on" name="starts_on" class="input @error('starts_on') input--error @enderror" required value="{{ old('starts_on', $term->starts_on->format('Y-m-d')) }}">
                @error('starts_on')
                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="ends_on" class="label">End date</label>
                <input type="date" id="ends_on" name="ends_on" class="input @error('ends_on') input--error @enderror" required value="{{ old('ends_on', $term->ends_on->format('Y-m-d')) }}">
                @error('ends_on')
                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <fieldset class="border rounded p-4 space-y-4">
            <legend class="text-sm font-medium">Submission window (optional)</legend>
            <p class="text-sm text-muted">When set, students can only submit proposals within this window.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="submission_opens_at" class="label">Opens at</label>
                    <input type="datetime-local" id="submission_opens_at" name="submission_opens_at" class="input @error('submission_opens_at') input--error @enderror" value="{{ old('submission_opens_at', $term->submission_opens_at?->format('Y-m-d\TH:i')) }}">
                    @error('submission_opens_at')
                        <p class="text-danger text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="submission_closes_at" class="label">Closes at</label>
                    <input type="datetime-local" id="submission_closes_at" name="submission_closes_at" class="input @error('submission_closes_at') input--error @enderror" value="{{ old('submission_closes_at', $term->submission_closes_at?->format('Y-m-d\TH:i')) }}">
                    @error('submission_closes_at')
                        <p class="text-danger text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </fieldset>

        <div>
            <label class="label flex items-center gap-2">
                <input type="checkbox" name="is_active" class="checkbox" {{ old('is_active', $term->is_active) ? 'checked' : '' }}>
                <span>Set as active term</span>
            </label>
            @error('is_active')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
            @if ($term->is_active)
                <p class="text-sm text-muted mt-1">This is currently the active term.</p>
            @endif
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t">
            <a href="{{ route('admin.terms.index') }}" class="btn btn--secondary">Cancel</a>
            <button type="submit" class="btn btn--primary">Save changes</button>
        </div>
    </form>
</div>
@endsection