@extends('layouts.app')

@section('eyebrow', 'Administration / Terms')
@section('title', 'Academic terms')

@section('content')
<div class="page-head">
    <div class="page-head__text">
        <h1>Academic terms</h1>
        <p class="page-head__lede">Each term owns its groups, proposals and archived titles.</p>
    </div>
</div>
<div class="card">
    <header class="card__header">
        <h2 class="card__title">All terms</h2>
        <div class="spacer"></div>
        <a href="{{ route('admin.terms.create') }}" class="btn btn--primary">
            <x-icon name="plus" :size="15" />
            Add term
        </a>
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
            <div class="term-ledger-head">
                <span class="small muted">
                    {{ $terms->total() }} {{ Str::plural('term', $terms->total()) }} on record · newest first
                </span>
                <span class="term-ledger-head__hint">
                    <x-icon name="chevron-down" :size="13" />
                    Scroll the ledger to browse
                </span>
            </div>

            <div class="term-ledger" tabindex="0" role="list" aria-label="Academic terms ledger, scrollable">
                @foreach ($terms as $term)
                    <article class="term-entry {{ $term->is_active ? 'term-entry--active' : '' }}" role="listitem">
                        <div class="term-entry__marker" aria-hidden="true">
                            {{ substr($term->school_year, 0, 4) }}
                        </div>

                        <div class="term-entry__main">
                            <div class="term-entry__top">
                                <div>
                                    <h3 class="term-entry__title">
                                        {{ $term->school_year }}
                                        <span class="term-entry__semester">{{ $term->semester }} semester</span>
                                    </h3>
                                    <div class="term-entry__meta">
                                        <span>
                                            <x-icon name="calendar" :size="13" />
                                            {{ $term->starts_on->format('M j, Y') }} – {{ $term->ends_on->format('M j, Y') }}
                                        </span>
                                        <span>
                                            <x-icon name="clock" :size="13" />
                                            @if ($term->submission_opens_at && $term->submission_closes_at)
                                                Submissions {{ $term->submission_opens_at->format('M j') }} – {{ $term->submission_closes_at->format('M j, Y') }}
                                            @else
                                                Submission window not set
                                            @endif
                                        </span>
                                    </div>
                                </div>

                                @if ($term->is_active)
                                    <span class="badge success badge--plain">Active</span>
                                @else
                                    <span class="badge neutral badge--plain">Inactive</span>
                                @endif
                            </div>
                        </div>

                        <div class="term-entry__actions">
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
                    </article>
                @endforeach
            </div>

            @include('partials.table-pagination', [
                'paginator' => $terms,
                'perPageOptions' => [10, 20, 50, 100],
            ])
        @else
            <div class="empty">
                <div class="empty__icon"><x-icon name="calendar" :size="22" /></div>
                <h3>No terms created yet</h3>
                <p>Create the first academic term so proposal submission windows can be configured.</p>
                <a class="btn" href="{{ route('admin.terms.create') }}">Add term</a>
            </div>
        @endif
    </div>
</div>
@endsection
