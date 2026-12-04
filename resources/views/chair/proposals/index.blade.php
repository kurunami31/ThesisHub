@extends('layouts.app')

@section('title', 'Review queue')
@section('eyebrow', $term?->label() ?? 'All terms')

@push('scripts')
    <script type="module">
        import { initQueuePolling } from '/build/assets/app.js';
        initQueuePolling({{ $term?->id ?? 'null' }});
    </script>
@endpush

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>Proposals</h1>
            <p class="page-head__lede">
                Oldest submissions first. A title can only be approved once it has been
                opened for review, and every decision is attributed.
            </p>
        </div>
    </div>

    <nav class="row mb-2" aria-label="Filter by status">
        <a
            class="btn btn--sm {{ empty($filters['status']) ? '' : 'btn--ghost' }}"
            href="{{ route('chair.proposals.index', array_filter(['search' => $filters['search'], 'specialization_id' => $filters['specialization_id']])) }}"
        >
            All <span class="mono" id="queue-count-all">{{ $total }}</span>
        </a>
        @foreach (\App\Enums\ProposalStatus::cases() as $case)
            <a
                class="btn btn--sm {{ ($filters['status'] ?? null) === $case->value ? '' : 'btn--ghost' }}"
                href="{{ route('chair.proposals.index', array_filter(['status' => $case->value, 'search' => $filters['search'], 'specialization_id' => $filters['specialization_id']])) }}"
            >
                {{ $case->label() }} <span class="mono" id="queue-count-{{ $case->value }}">{{ $counts[$case->value] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <div id="queue-poll-indicator" class="small muted mb-2" style="display: none;" aria-live="polite"></div>

    <section class="card">
        <div class="card__head">
            <form class="row" method="GET" action="{{ route('chair.proposals.index') }}" style="flex: 1;">
                @if (! empty($filters['status']))
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                @endif

                <label class="visually-hidden" for="search">Search titles</label>
                <input
                    class="input"
                    id="search"
                    name="search"
                    type="search"
                    value="{{ $filters['search'] }}"
                    placeholder="Search titles…"
                    style="max-width: 280px;"
                >

                <label class="visually-hidden" for="specialization_id">Track</label>
                <select class="select" id="specialization_id" name="specialization_id" style="max-width: 220px;">
                    <option value="">All tracks</option>
                    @foreach ($specializations as $specialization)
                        <option value="{{ $specialization->id }}" @selected((int) $filters['specialization_id'] === $specialization->id)>
                            {{ $specialization->name }}
                        </option>
                    @endforeach
                </select>

                <button class="btn btn--ghost btn--sm" type="submit">
                    <x-icon name="search" :size="14" />
                    Filter
                </button>

                @if ($filters['search'] || $filters['specialization_id'] || $filters['status'])
                    <a class="btn btn--quiet btn--sm" href="{{ route('chair.proposals.index') }}">Clear</a>
                @endif
            </form>
        </div>

        @if ($proposals->isEmpty())
            <div class="empty">
                <h3>No proposals match</h3>
                <p>Try a different status or clear the search. A proposal appears here as soon as a group submits it.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Group</th>
                            <th>Track</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th class="num">Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($proposals as $proposal)
                            <tr>
                                <td class="title-cell">
                                    <a href="{{ route('chair.proposals.show', $proposal) }}">
                                        <strong>{{ $proposal->title }}</strong>
                                    </a>
                                    <div class="muted">
                                        v{{ $proposal->version }}
                                        @if ($proposal->decidedBy)
                                            · decided by {{ $proposal->decidedBy->name }}
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="mono">{{ $proposal->group?->code }}</div>
                                    <div class="muted">{{ $proposal->group?->program?->code }}</div>
                                </td>
                                <td class="small">{{ $proposal->specialization?->name ?? '—' }}</td>
                                <td><x-status :status="$proposal->status" /></td>
                                <td class="small nowrap">
                                    {{ $proposal->submitted_at?->format('j M Y') ?? '—' }}
                                </td>
                                <td class="num">
                                    @if ($proposal->similarity_score !== null)
                                        <span class="{{ $proposal->similarity_score >= (float) config('thesishub.block_threshold') ? 'text-danger' : 'muted' }}">
                                            {{ number_format($proposal->similarity_score * 100, 0) }}%
                                        </span>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card__foot">
                {{ $proposals->links() }}
            </div>
        @endif
    </section>
@endsection
