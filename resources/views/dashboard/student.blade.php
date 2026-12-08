@extends('layouts.app')

@section('title', 'My capstone')
@section('eyebrow', $term?->label() ?? 'No active term')

@section('content')
    @php
        $status = $proposal?->status;
        $deadline = $term?->submission_closes_at;
        $daysLeft = $deadline ? (int) now()->startOfDay()->diffInDays($deadline->startOfDay(), false) : null;

        $checks = [
            'title' => $proposal !== null && mb_strlen($proposal->title) >= 20,
            'abstract' => $proposal !== null && mb_strlen($proposal->abstract) >= 150,
            'track' => $proposal?->specialization_id !== null,
            'match' => $proposal !== null && ! $matches->contains(fn ($match) => $match->isBlocking()),
        ];
        $readiness = $proposal === null ? 0 : (int) round((collect($checks)->filter()->count() / count($checks)) * 100);

        $nextStep = match (true) {
            $proposal === null => ['Write the first draft', 'Start with a specific title and an abstract; you can keep editing until you submit.', 'Write a proposal'],
            $status === \App\Enums\ProposalStatus::Revision => ['Read the chair’s note and revise', $proposal->decision_notes ?: 'The chair asked for changes before this title can be approved.', 'Open my proposal'],
            $status === \App\Enums\ProposalStatus::Draft => ['Finish the draft, then submit', 'Run the similarity check and submit when the title reads as final. Nothing reaches the chair until you do.', 'Open my proposal'],
            $status === \App\Enums\ProposalStatus::Submitted => ['Waiting for review', 'The chair can see the submission. You will be notified when the status changes.', 'View my proposal'],
            $status === \App\Enums\ProposalStatus::UnderReview => ['The title is under review', 'The text is locked while it is being read. The chair records the decision.', 'View my proposal'],
            $status === \App\Enums\ProposalStatus::Approved => ['This title is cleared', 'Keep the approved record here. Your adviser can guide the next stage.', 'View the decision'],
            default => ['Read the decision', $proposal->decision_notes ?: 'The chair recorded a decision on this proposal.', 'View my proposal'],
        };
    @endphp

    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ $group?->code ?? 'Your capstone' }}</h1>
            <p class="page-head__lede">
                Your group's single working document for the term. Nothing reaches the chair
                until you submit it, and a submitted title is checked against the archive first.
            </p>
        </div>
        @if ($group)
            <div class="page-head__actions">
                <a class="btn" href="{{ route('student.proposal.show') }}">
                    {{ $proposal ? 'Open my proposal' : 'Write a proposal' }}
                    <x-icon name="arrow-right" :size="15" />
                </a>
            </div>
        @endif
    </div>

    @if ($group === null)
        <section class="card">
            <div class="empty">
                <div class="empty__icon"><x-icon name="users" :size="22" /></div>
                <h3>You are not leading a group this term</h3>
                <p>
                    Group leadership is recorded by the department. If you believe this is wrong,
                    ask your chair to check the group roster for {{ $term?->label() ?? 'the active term' }}.
                </p>
            </div>
        </section>
    @else
        <div class="grid grid--4 mb-2">
            <div class="stat">
                <span class="stat__icon info" aria-hidden="true"><x-icon name="document" :size="19" /></span>
                <div>
                    <p class="stat__label">Current stage</p>
                    <p class="stat__value stat__value--text">{{ $status?->label() ?? 'Not started' }}</p>
                    <p class="stat__note">{{ $proposal ? 'Version '.$proposal->version : 'No proposal on record' }}</p>
                </div>
            </div>

            <div class="stat">
                <span class="stat__icon {{ $daysLeft !== null && $daysLeft <= 3 ? 'warn' : '' }}" aria-hidden="true"><x-icon name="calendar" :size="19" /></span>
                <div>
                    <p class="stat__label">Submission window</p>
                    <p class="stat__value">
                        @if ($deadline === null)
                            —
                        @elseif ($daysLeft !== null && $daysLeft >= 0)
                            {{ $daysLeft }} <span class="stat__unit">days</span>
                        @else
                            Closed
                        @endif
                    </p>
                    <p class="stat__note">{{ $deadline?->format('j M Y') ?? 'Not configured' }}</p>
                </div>
            </div>

            <div class="stat">
                <span class="stat__icon {{ $proposal?->similarity_score === null ? '' : ($proposal->similarity_score >= (float) config('thesishub.block_threshold') ? 'danger' : 'warn') }}" aria-hidden="true"><x-icon name="search" :size="19" /></span>
                <div>
                    <p class="stat__label">Highest match</p>
                    <p class="stat__value">
                        {{ $proposal?->similarity_score !== null ? number_format($proposal->similarity_score * 100, 0).'%' : '—' }}
                    </p>
                    <p class="stat__note">Block line {{ number_format((float) config('thesishub.block_threshold') * 100, 0) }}%</p>
                </div>
            </div>

            <div class="stat">
                <span class="stat__icon {{ $readiness >= 100 ? 'success' : 'warn' }}" aria-hidden="true"><x-icon name="check-circle" :size="19" /></span>
                <div>
                    <p class="stat__label">Draft readiness</p>
                    <p class="stat__value">{{ $readiness }}%</p>
                    <p class="stat__note">{{ collect($checks)->filter()->count() }} of {{ count($checks) }} checks complete</p>
                </div>
            </div>
        </div>

        <div class="grid grid--2">
            <div class="stack">
                <section class="card">
                    <div class="card__head">
                        <h2>Current proposal</h2>
                        <div class="spacer"></div>
                        @if ($proposal)
                            <x-status :status="$proposal->status" />
                        @else
                            <span class="badge badge--plain badge--neutral">Not started</span>
                        @endif
                    </div>

                    <div class="card__body">
                        @if ($proposal === null)
                            <div class="empty" style="padding: 26px 8px;">
                                <h3>No proposal yet</h3>
                                <p>Your group has no proposal on record. Start with a title and an abstract; keep editing until it is ready to submit.</p>
                                <a class="btn" href="{{ route('student.proposal.show') }}">Write the first draft</a>
                            </div>
                        @else
                            <div class="eyebrow">{{ $proposal->specialization?->name ?? 'No track set' }} · version {{ $proposal->version }}</div>
                            <h2 class="mt-1" style="font-size: 22px;">{{ $proposal->title }}</h2>

                            <p class="small muted mt-2" style="max-width: 66ch;">
                                {{ \Illuminate\Support\Str::limit($proposal->abstract, 240) }}
                            </p>

                            @if ($status === \App\Enums\ProposalStatus::Revision)
                                <div class="alert alert--warning mt-2">
                                    <x-icon name="alert" />
                                    <div class="alert__body">
                                        <div class="alert__title">Returned for revision</div>
                                        <div>{{ $proposal->decision_notes ?: 'The chair asked for changes before this can be approved.' }}</div>
                                    </div>
                                </div>
                            @elseif ($status === \App\Enums\ProposalStatus::Rejected)
                                <div class="alert alert--danger mt-2">
                                    <x-icon name="alert" />
                                    <div class="alert__body">
                                        <div class="alert__title">Not approved</div>
                                        <div>{{ $proposal->decision_notes ?: 'No reason was recorded.' }}</div>
                                    </div>
                                </div>
                            @elseif ($status === \App\Enums\ProposalStatus::Approved)
                                <div class="alert alert--success mt-2">
                                    <x-icon name="check" />
                                    <div class="alert__body">
                                        <div class="alert__title">Approved</div>
                                        <div>This title is cleared for the term. Your adviser can guide the next stage.</div>
                                    </div>
                                </div>
                            @endif

                            <div class="callout mt-2">
                                <span class="callout__icon" aria-hidden="true"><x-icon name="spark" :size="16" /></span>
                                <div class="callout__body">
                                    <div class="callout__title">{{ $nextStep[0] }}</div>
                                    <div class="callout__text">{{ $nextStep[1] }}</div>
                                    <div class="callout__actions">
                                        <a class="btn btn--secondary btn--sm" href="{{ route('student.proposal.show') }}">{{ $nextStep[2] }}</a>
                                    </div>
                                </div>
                            </div>

                            <ol class="timeline mt-3">
                                <li data-state="done">
                                    <div class="timeline__label">Draft</div>
                                    <div class="timeline__meta">Only your group can see it</div>
                                </li>
                                <li data-state="{{ $status === \App\Enums\ProposalStatus::Draft ? 'current' : 'done' }}">
                                    <div class="timeline__label">Submitted</div>
                                    <div class="timeline__meta">{{ $proposal->submitted_at?->format('j M Y, g:i a') ?? 'Not submitted yet' }}</div>
                                </li>
                                <li data-state="{{ in_array($status, [\App\Enums\ProposalStatus::UnderReview, \App\Enums\ProposalStatus::Approved, \App\Enums\ProposalStatus::Rejected], true) ? 'done' : ($status === \App\Enums\ProposalStatus::Submitted ? 'current' : '') }}">
                                    <div class="timeline__label">Under review</div>
                                    <div class="timeline__meta">Adviser and chair evaluate the title</div>
                                </li>
                                <li data-state="{{ in_array($status, [\App\Enums\ProposalStatus::Approved, \App\Enums\ProposalStatus::Rejected], true) ? 'done' : ($status === \App\Enums\ProposalStatus::UnderReview ? 'current' : '') }}">
                                    <div class="timeline__label">Decision</div>
                                    <div class="timeline__meta">{{ $proposal->decided_at?->format('j M Y') ?? 'Pending' }}</div>
                                </li>
                            </ol>
                        @endif
                    </div>
                </section>

                @if ($proposal)
                    <section class="card">
                        <div class="card__head">
                            <h2>Similarity against the archive</h2>
                            <div class="spacer"></div>
                            <a class="btn btn--quiet btn--sm" href="{{ route('student.proposal.show') }}">Full detail</a>
                        </div>
                        <div class="card__body">
                            @include('partials.matches', ['matches' => $matches])
                        </div>
                    </section>
                @endif
            </div>

            <div class="stack">
                <section class="card" data-readiness>
                    <div class="card__head">
                        <h2>Draft readiness</h2>
                        <div class="spacer"></div>
                        <span class="badge badge--plain badge--{{ $readiness >= 100 ? 'success' : ($readiness >= 50 ? 'warning' : 'neutral') }}">{{ $readiness }}%</span>
                    </div>
                    <div class="card__body">
                        <div class="progress" role="progressbar" aria-valuenow="{{ $readiness }}" aria-valuemax="100" aria-label="Draft readiness {{ $readiness }} percent">
                            <div class="progress__fill {{ $readiness >= 100 ? 'progress__fill--success' : ($readiness >= 50 ? '' : 'progress__fill--warning') }}" style="width: {{ $readiness }}%;"></div>
                        </div>

                        <ul class="checklist">
                            <li class="checklist__item" data-check="title" data-done="{{ $checks['title'] ? 'true' : 'false' }}">
                                <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                Specific title (at least 4 words)
                            </li>
                            <li class="checklist__item" data-check="abstract" data-done="{{ $checks['abstract'] ? 'true' : 'false' }}">
                                <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                Abstract of at least 150 characters
                            </li>
                            <li class="checklist__item" data-check="track" data-done="{{ $checks['track'] ? 'true' : 'false' }}">
                                <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                Track selected
                            </li>
                            <li class="checklist__item" data-check="match" data-done="{{ $checks['match'] ? 'true' : 'false' }}">
                                <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                No blocking archive match
                            </li>
                        </ul>
                    </div>
                </section>

                <section class="card">
                    <div class="card__head">
                        <h2>Group</h2>
                    </div>
                    <div class="card__body">
                        <dl class="dl">
                            <div class="dl__row">
                                <dt>Group code</dt>
                                <dd class="mono">{{ $group->code }}</dd>
                            </div>
                            <div class="dl__row">
                                <dt>Program</dt>
                                <dd>{{ $group->program?->code }}</dd>
                            </div>
                            <div class="dl__row">
                                <dt>Leader</dt>
                                <dd>{{ $group->leader?->user?->name }}</dd>
                            </div>
                            <div class="dl__row">
                                <dt>Status</dt>
                                <dd><span class="badge badge--plain badge--{{ $group->status->tone() }}">{{ $group->status->label() }}</span></dd>
                            </div>
                            <div class="dl__row">
                                <dt>Adviser</dt>
                                <dd>
                                    @if ($group->adviser)
                                        <span style="font-weight: 600; display: block;">{{ $group->adviser->user?->name }}</span>
                                        <span class="small muted" style="display: block;">{{ $group->adviser->academic_rank ?? 'Faculty' }}</span>
                                    @else
                                        <span class="small text-warning" style="display: inline-flex; align-items: center; gap: 6px;">
                                            <x-icon name="alert" :size="14" />
                                            Not yet assigned by the chair
                                        </span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section class="card">
                    <div class="card__head">
                        <h2>How vetting works</h2>
                    </div>
                    <div class="card__body">
                        <p class="mb-2" style="max-width: 70ch; margin-bottom: 12px;">
                            On submit, your title is compared with every stored proposal using
                            three measures. A close match is refused before the chair ever sees it.
                        </p>
                        <p class="muted mb-0" style="max-width: 70ch;">
                            A warning between
                            {{ number_format((float) config('thesishub.warn_threshold') * 100, 0) }}%
                            and
                            {{ number_format((float) config('thesishub.block_threshold') * 100, 0) }}%
                            means you may still submit, but the overlap is recorded.
                        </p>
                    </div>
                </section>
            </div>
        </div>
    @endif
@endsection
