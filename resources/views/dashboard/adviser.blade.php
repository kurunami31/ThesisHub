@extends('layouts.app')

@section('title', 'Supervision overview')
@section('eyebrow', 'Adviser')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ $profile?->user?->name ?? auth()->user()->name }}</h1>
            <p class="page-head__lede">
                Your advisees for this term. You recommend a decision on each proposal;
                the department chair records the final one.
            </p>
        </div>
        <div class="page-head__actions">
            <a class="btn" href="{{ route('adviser.advisees.index') }}">
                Open advisee list
                <x-icon name="arrow-right" :size="15" />
            </a>
        </div>
    </div>

    @php($pct = min(100, (float) ($loadRow->utilisation_pct ?? 0)))

    <div class="grid grid--4 mb-2">
        <div class="stat">
            <div class="stat__label">Groups supervised</div>
            <div class="stat__value">{{ $groups->count() }}</div>
            <div class="stat__note">Forming or active</div>
        </div>
        <div class="stat stat--warning">
            <div class="stat__label">Awaiting your review</div>
            <div class="stat__value">{{ $awaiting->count() }}</div>
            <div class="stat__note">Submitted or under review</div>
        </div>
        <div class="stat">
            <div class="stat__label">Capacity</div>
            <div class="stat__value">{{ $loadRow->max_advisees ?? $profile?->max_advisees ?? '—' }}</div>
            <div class="stat__note">Maximum groups per term</div>
        </div>
        <div class="stat {{ $pct >= 100 ? 'stat--danger' : ($pct >= 80 ? 'stat--warning' : 'stat--success') }}">
            <div class="stat__label">Utilisation</div>
            <div class="stat__value">{{ number_format($pct, 0) }}%</div>
            <div class="stat__note">{{ (int) ($loadRow->slots_remaining ?? 0) }} slots remaining</div>
        </div>
    </div>

    @if ($profile !== null && $profile->specializations->isNotEmpty())
        <p class="small muted">
            Tagged for
            {{ $profile->specializations->map(fn ($track) => $track->name)->join(', ') }}.
        </p>
    @endif

    <section class="card">
        <div class="card__head">
            <h2>Your advisees</h2>
            <div class="spacer"></div>
            <span class="badge badge--plain badge--neutral">{{ $groups->count() }} groups</span>
        </div>

        @if ($groups->isEmpty())
            <div class="empty">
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
@endsection
