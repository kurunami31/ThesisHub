@extends('layouts.app')

@section('title', 'Supervision overview')
@section('eyebrow', 'Adviser')

@section('content')
    @php($pct = min(100, (float) ($loadRow->utilisation_pct ?? 0)))

    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ $profile?->user?->name ?? auth()->user()->name }}</h1>
            <p class="page-head__lede">
                Your advisees for this term. You recommend a decision on each proposal; the
                department chair records the final one.
            </p>
        </div>
        <div class="page-head__actions">
            <a class="btn" href="{{ route('adviser.advisees.index') }}">
                Open advisee list
                <x-icon name="arrow-right" :size="15" />
            </a>
        </div>
    </div>

    <div class="grid grid--4 mb-2">
        <div class="stat">
            <span class="stat__icon info" aria-hidden="true"><x-icon name="users" :size="19" /></span>
            <div>
                <p class="stat__label">Groups supervised</p>
                <p class="stat__value">{{ $groups->count() }}</p>
                <p class="stat__note">Forming or active</p>
            </div>
        </div>
        <div class="stat">
            <span class="stat__icon warn" aria-hidden="true"><x-icon name="clock" :size="19" /></span>
            <div>
                <p class="stat__label">Awaiting your review</p>
                <p class="stat__value">{{ $awaiting->count() }}</p>
                <p class="stat__note">Submitted or under review</p>
            </div>
        </div>
        <div class="stat">
            <span class="stat__icon" aria-hidden="true"><x-icon name="user-check" :size="19" /></span>
            <div>
                <p class="stat__label">Capacity</p>
                <p class="stat__value">{{ $loadRow->max_advisees ?? $profile?->max_advisees ?? '—' }}</p>
                <p class="stat__note">Maximum groups per term</p>
            </div>
        </div>
        <div class="stat">
            <span class="stat__icon {{ $pct >= 100 ? 'danger' : ($pct >= 80 ? 'warn' : 'success') }}" aria-hidden="true"><x-icon name="bar-chart" :size="19" /></span>
            <div>
                <p class="stat__label">Utilisation</p>
                <p class="stat__value">{{ number_format($pct, 0) }}%</p>
                <p class="stat__note">{{ (int) ($loadRow->slots_remaining ?? 0) }} slots remaining</p>
            </div>
        </div>
    </div>

    <div class="stack">
        <section class="card">
            <div class="card__head">
                <h2>Your advisees</h2>
                <div class="spacer"></div>
                <span class="badge badge--plain badge--neutral">{{ $groups->count() }} groups</span>
            </div>

            @if ($groups->isEmpty())
                <div class="empty">
                    <div class="empty__icon"><x-icon name="user-check" :size="22" /></div>
                    <h3>No groups assigned yet</h3>
                    <p>The chair assigns groups from the adviser load board. Check back after the next assignment round.</p>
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
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($groups as $group)
                                <tr>
                                    <td>
                                        <div class="mono">{{ $group->code }}</div>
                                        <div class="muted">{{ $group->program?->code }}</div>
                                    </td>
                                    <td>
                                        {{ $group->leader?->user?->name ?? '—' }}
                                        <div class="muted mono">{{ $group->leader?->student_number }}</div>
                                    </td>
                                    <td class="title-cell">
                                        @if ($group->latestProposal)
                                            <strong>{{ $group->latestProposal->title }}</strong>
                                            <div class="muted">
                                                {{ $group->latestProposal->specialization?->name ?? 'No track set' }}
                                                · v{{ $group->latestProposal->version }}
                                            </div>
                                        @else
                                            <span class="muted">No proposal yet</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($group->latestProposal)
                                            <x-status :status="$group->latestProposal->status" />
                                        @else
                                            <span class="badge badge--plain badge--neutral">No proposal</span>
                                        @endif
                                    </td>
                                    <td class="num">
                                        @if ($group->latestProposal)
                                            <a class="btn btn--ghost btn--sm" href="{{ route('adviser.proposals.show', $group->latestProposal) }}">
                                                Review
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="grid grid--2">
            <section class="card">
                <div class="card__head">
                    <h2>Term capacity</h2>
                </div>
                <div class="card__body">
                    <div class="row" style="gap: 20px; align-items: center;">
                        <div class="capacity-ring" style="--value: {{ $pct }};" role="img" aria-label="{{ number_format($pct, 0) }} percent of capacity used">
                            <div class="capacity-ring__inner">
                                <div class="capacity-ring__value">{{ number_format($pct, 0) }}%</div>
                                <span class="capacity-ring__label">used</span>
                            </div>
                        </div>
                        <div>
                            <div style="font-size: 13.5px; font-weight: 600;">
                                {{ $groups->count() }} of {{ $loadRow->max_advisees ?? $profile?->max_advisees ?? '—' }} groups
                            </div>
                            <div class="small muted mt-1">
                                {{ (int) ($loadRow->slots_remaining ?? 0) }} slots remaining this term.
                            </div>
                            @if ($pct >= 100)
                                <div class="badge badge--danger mt-1">At capacity</div>
                            @elseif ($pct >= 80)
                                <div class="badge badge--warning mt-1">Nearly full</div>
                            @else
                                <div class="badge badge--success mt-1">Capacity available</div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            @if ($profile !== null && $profile->specializations->isNotEmpty())
                <section class="card">
                    <div class="card__head">
                        <h2>Tagged tracks</h2>
                    </div>
                    <div class="card__body">
                        <div class="row">
                            @foreach ($profile->specializations as $track)
                                <span class="chip">{{ $track->name }}</span>
                            @endforeach
                        </div>
                        <p class="small muted mt-2 mb-0">
                            The chair uses these tags when matching groups to advisers.
                        </p>
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection
