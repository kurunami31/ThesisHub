@extends('layouts.app')

@section('eyebrow', 'Administration / Terms')
@section('title', 'Academic terms')

@section('content')
<div class="card">
    <header class="card__header">
        <h2 class="card__title">All terms</h2>
        <a href="{{ route('admin.terms.create') }}" class="btn btn--primary">Add term</a>
    </header>

    <div class="card__body p-0">
        @include('partials.table-filters', [
            'filters' => [
                'is_active' => [
                    'type' => 'select',
                    'label' => 'Status',
                    'id' => 'is_active',
                    'name' => 'is_active',
                    'options' => ['1' => 'Active', '0' => 'Inactive'],
                    'placeholder' => 'All statuses',
                    'col' => '',
                ],
            ],
            'searchPlaceholder' => 'School year (e.g., 2025-2026)',
            'searchValue' => request('search'),
            'columns' => [
                'search' => [
                    'id' => 'search',
                    'name' => 'search',
                    'label' => 'Search',
                    'col' => 'lg:col-span-3',
                ],
            ],
        ])

        @if ($terms->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Term</th>
                            <th scope="col">Period</th>
                            <th scope="col">Submission window</th>
                            <th scope="col" class="text-center">Status</th>
                            <th scope="col">Actions</th>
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
                                        <span class="badge success badge--plain">Active</span>
                                    @else
                                        <span class="badge neutral badge--plain">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <a href="{{ route('admin.terms.edit', $term) }}" class="btn btn--ghost btn--sm">Edit</a>

                                        @if (! $term->is_active)
                                            <form method="POST" action="{{ route('admin.terms.activate', $term) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="btn btn--primary btn--sm"
                                                    data-confirm="Activate this term? This will deactivate the current active term.">
                                                    Activate
                                                </button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('admin.terms.destroy', $term) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--ghost btn--sm btn--danger"
                                                data-confirm="Delete this term? This cannot be undone.">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.table-pagination', [
                'paginator' => $terms,
                'perPageOptions' => [10, 20, 50, 100],
            ])
        @else
            <p class="text-muted p-8 text-center">No terms created yet.</p>
        @endif
    </div>
</div>
@endsection