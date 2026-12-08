@extends('layouts.app')

@section('title', 'Department overview')
@section('eyebrow', $term?->label() ?? 'No active term')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>Everything waiting on a decision</h1>
            <p class="page-head__lede">
                Proposals rise to the top as they age, and advisers are shown against the load
                they are actually carrying this term.
            </p>
        </div>
        <div class="page-head__actions">
            <a class="btn btn--ghost" href="{{ route('chair.advisers.index') }}">Adviser load</a>
            <a class="btn" href="{{ route('chair.proposals.index') }}">
                Open review queue
                <x-icon name="arrow-right" :size="15" />
            </a>
        </div>
    </div>

    <div class="grid grid--4 mb-2">
        <div class="stat">
            <span class="stat__icon warn" aria-hidden="true"><x-icon name="clock" :size="19" /></span>
            <div>
                <p class="stat__label">Awaiting decision</p>
                <p class="stat__value">{{ $stats['pending'] }}</p>
                <p class="stat__note">Submitted or under review</p>
            </div>
        </div>
        <div class="stat">
            <span class="stat__icon success" aria-hidden="true"><x-icon name="check-circle" :size="19" /></span>
            <div>
                <p class="stat__label">Approved this term</p>
                <p class="stat__value">{{ $stats['approved'] }}</p>
                <p class="stat__note">Cleared to proceed</p>
            </div>
        </div>
        <div class="stat">
            <span class="stat__icon info" aria-hidden="true"><x-icon name="users" :size="19" /></span>
            <div>
                <p class="stat__label">Groups without an adviser</p>
                <p class="stat__value">{{ $stats['unassigned'] }}</p>
                <p class="stat__note">Forming or active</p>
            </div>
        </div>
        <div class="stat">
            <span class="stat__icon danger" aria-hidden="true"><x-icon name="alert-triangle" :size="19" /></span>
            <div>
                <p class="stat__label">Advisers at capacity</p>
                <p class="stat__value">{{ $stats['at_capacity'] }}</p>
                <p class="stat__note">No free slots left</p>
            </div>
        </div>
    </div>

    <div class="grid grid--2">
        <section class="card">
            <div class="card__head">
                <h2>Oldest first</h2>
                <div class="spacer"></div>
                <a class="btn btn--quiet btn--sm" href="{{ route('chair.proposals.index') }}">View all</a>
            </div>

            @if ($queue->isEmpty())
                <div class="empty">
                    <div class="empty__icon"><x-icon name="check-circle" :size="22" /></div>
                    <h3>Nothing is waiting</h3>
                    <p>Every submitted proposal has a recorded decision.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Group</th>
                                <th class="num">Waiting</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($queue as $proposal)
                                @php($days = $proposal->submitted_at ? (int) $proposal->submitted_at->diffInDays(now()) : 0)
                                <tr>
                                    <td class="title-cell">
                                        <a href="{{ route('chair.proposals.show', $proposal) }}">
                                            <strong>{{ $proposal->title }}</strong>
                                        </a>
                                        <div class="muted">
                                            {{ $proposal->specialization?->name ?? 'No track set' }}
                                            · v{{ $proposal->version }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="mono">{{ $proposal->group?->code }}</div>
                                        <div class="muted">{{ $proposal->group?->program?->code }}</div>
                                    </td>
                                    <td class="num {{ $days >= 7 ? 'text-danger' : '' }}">
                                        {{ $days }} {{ Str::plural('day', $days) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <div class="card__head">
                <h2>Adviser load</h2>
                <div class="spacer"></div>
                <span class="badge badge--plain badge--neutral">{{ $load->count() }} faculty</span>
            </div>

            <div class="card__body">
                @forelse ($load as $row)
                    @php($pct = min(100, (float) $row->utilisation_pct))
                    <article class="chart-row chart-row--stacked">
                        <div class="chart-row__label">{{ $row->adviser_name }}</div>
                        <div class="chart-row__caption">{{ $row->active_groups }} of {{ $row->max_advisees }} groups</div>
                        <div class="chart-row__value mono {{ (int) $row->slots_remaining <= 0 ? 'text-danger' : ((int) $row->slots_remaining === 1 ? 'text-warning' : 'muted') }}">{{ (int) $row->slots_remaining }} left</div>
                        <div class="chart-row__track">
                            <div
                                class="chart-row__bar {{ (int) $row->slots_remaining <= 0 ? 'chart-row__bar--danger' : ($pct >= 80 ? 'chart-row__bar--warning' : 'chart-row__bar--primary') }}"
                                style="width: {{ $pct }}%"
                                role="progressbar"
                                aria-valuenow="{{ min(100, (int) $pct) }}"
                                aria-valuemax="100"
                                aria-label="{{ $row->adviser_name }}: {{ $row->active_groups }} of {{ $row->max_advisees }} groups"
                            ></div>
                        </div>
                    </article>
                @empty
                    <p class="muted mb-0">No faculty profiles are on record.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="card mt-3">
        <div class="card__head">
            <h2>Groups still without an adviser</h2>
            <div class="spacer"></div>
            <a class="btn btn--ghost btn--sm" href="{{ route('chair.advisers.index') }}">Assign</a>
        </div>

        @if ($unassigned->isEmpty())
            <div class="empty">
                <div class="empty__icon"><x-icon name="user-check" :size="22" /></div>
                <h3>Every group has an adviser</h3>
                <p>Nothing to balance right now.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Group</th>
                            <th>Leader</th>
                            <th>Proposal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($unassigned as $group)
                            <tr>
                                <td>
                                    <div class="mono">{{ $group->code }}</div>
                                    <div class="muted">{{ $group->program?->code }}</div>
                                </td>
                                <td>
                                    {{ $group->leader?->user?->name ?? 'Unassigned leader' }}
                                    <div class="muted mono">{{ $group->leader?->student_number }}</div>
                                </td>
                                <td class="title-cell">
                                    {{ $group->latestProposal?->title ?? 'No proposal yet' }}
                                </td>
                                <td>
                                    @if ($group->latestProposal)
                                        <x-status :status="$group->latestProposal->status" />
                                    @else
                                        <span class="badge badge--plain badge--neutral">No proposal</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
