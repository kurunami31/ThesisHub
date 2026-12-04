@extends('layouts.app')

@section('eyebrow', 'Administration / Terms')
@section('title', 'Academic terms')

@section('content')
<div class="card mb-6">
    <header class="card__header">
        <h2 class="card__title">All terms</h2>
        <a href="{{ route('admin.terms.create') }}" class="btn btn--primary">Add term</a>
    </header>

    <div class="card__body p-0">
        @if ($terms->isNotEmpty())
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Term</th>
                        <th scope="col">Period</th>
                        <th scope="col">Submission window</th>
                        <th scope="col" class="text-center">Status</th>
                        <th scope="col" class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($terms as $term)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $term->school_year }} — {{ $term->semester }}</div>
                            </td>
                            <td>
                                {{ $term->starts_on->format('M j, Y') }} – {{ $term->ends_on->format('M j, Y') }}
                            </td>
                            <td>
                                @if ($term->submission_opens_at && $term->submission_closes_at)
                                    {{ $term->submission_opens_at->format('M j, Y') }} – {{ $term->submission_closes_at->format('M j, Y') }}
                                @else
                                    <span class="text-muted">Not set</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($term->is_active)
                                    <span class="badge success">Active</span>
                                @else
                                    <span class="badge neutral">Inactive</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.terms.edit', $term) }}" class="btn btn--ghost btn--sm">Edit</a>

                                    @if (! $term->is_active)
                                        <form method="POST" action="{{ route('admin.terms.activate', $term) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="btn btn--primary btn--sm"
                                                onclick="return confirm('Activate this term? This will deactivate the current active term.')">
                                                Activate
                                            </button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('admin.terms.destroy', $term) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--ghost btn--sm btn--danger"
                                            onclick="return confirm('Delete this term? This cannot be undone.')">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="p-4 border-t">
                {{ $terms->links('pagination.thesishub') }}
            </div>
        @else
            <p class="text-muted p-8 text-center">No terms created yet.</p>
        @endif
    </div>
</div>
@endsection