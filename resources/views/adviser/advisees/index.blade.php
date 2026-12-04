@extends('layouts.app')

@section('title', 'My advisees')
@section('eyebrow', 'Adviser')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>My advisees</h1>
            <p class="page-head__lede">
                {{ $groups->count() }} {{ Str::plural('group', $groups->count()) }} under your supervision this term.
                Open a proposal to see its archive comparison and begin a review.
            </p>
        </div>
    </div>

    @php($pct = min(100, (float) ($loadRow->utilisation_pct ?? 0)))

    <div class="grid grid--3 mb-2">
        <div class="stat">
            <div class="stat__label">Groups</div>
            <div class="stat__value">{{ $groups->count() }}</div>
            <div class="stat__note">Forming or active</div>
        </div>
        <div class="stat stat--warning">
            <div class="stat__label">Waiting on you</div>
            <div class="stat__value">
                {{ $groups->filter(fn ($group) => in_array($group->latestProposal?->status, [\App\Enums\ProposalStatus::Submitted, \App\Enums\ProposalStatus::UnderReview], true))->count() }}
            </div>
            <div class="stat__note">Submitted or under review</div>
        </div>
        <div class="stat {{ $pct >= 100 ? 'stat--danger' : ($pct >= 80 ? 'stat--warning' : 'stat--success') }}">
            <div class="stat__label">Utilisation</div>
            <div class="stat__value">{{ number_format($pct, 0) }}%</div>
            <div class="stat__note">{{ (int) ($loadRow->slots_remaining ?? 0) }} of {{ $loadRow->max_advisees ?? $profile->max_advisees }} slots free</div>
        </div>
    </div>

    <section class="card">
        <div class="card__head">
            <h2>Groups</h2>
        </div>

        @if ($groups->isEmpty())
            <div class="empty">
                <h3>No groups yet</h3>
                <p>The chair assigns groups from the load board. You will see them here as soon as an assignment is recorded.</p>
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
                            <th class="num">Submitted</th>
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
                                <td class="num small">
                                    {{ $group->latestProposal?->submitted_at?->format('j M Y') ?? '—' }}
                                </td>
                                <td class="num">
                                    @if ($group->latestProposal)
                                        <a class="btn btn--ghost btn--sm" href="{{ route('adviser.proposals.show', $group->latestProposal) }}">
                                            Open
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
