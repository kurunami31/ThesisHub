@extends('layouts.app')

@section('title', 'My capstone')
@section('eyebrow', $term?->label() ?? 'No active term')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ $group?->code ?? 'Your capstone group' }}</h1>
            <p class="page-head__lede">
                One proposal per group per term. Nothing reaches the chair until you
                submit it, and a submitted title is checked against the archive first.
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
                <h3>You are not leading a group this term</h3>
                <p>
                    Group leadership is recorded by the department. If you believe this
                    is wrong, ask your chair to check the group roster for
                    {{ $term?->label() ?? 'the active term' }}.
                </p>
            </div>
        </section>
    @else
        @php($status = $proposal?->status)

        <div class="grid grid--sidebar">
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
                            <p class="mb-2">
                                Your group has no proposal on record yet. Start with a title
                                and an abstract; you can keep editing until you submit.
                            </p>
                            <a class="btn" href="{{ route('student.proposal.show') }}">Write the first draft</a>
                        @else
                            <div class="eyebrow">{{ $proposal->specialization?->name ?? 'No track set' }} · version {{ $proposal->version }}</div>
                            <h2 class="mt-1" style="font-size: 24px;">{{ $proposal->title }}</h2>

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

                            <ol class="timeline mt-3">
                                <li data-state="done">
                                    <div class="timeline__label">Draft</div>
                                    <div class="timeline__meta">Only your group can see it</div>
                                </li>
                                <li data-state="{{ $status === \App\Enums\ProposalStatus::Draft ? 'current' : 'done' }}">
                                    <div class="timeline__label">Submitted</div>
                                    <div class="timeline__meta">
                                        {{ $proposal->submitted_at?->format('j M Y, g:i a') ?? 'Not submitted yet' }}
                                    </div>
                                </li>
                                <li data-state="{{ in_array($status, [\App\Enums\ProposalStatus::UnderReview, \App\Enums\ProposalStatus::Approved, \App\Enums\ProposalStatus::Rejected], true) ? 'done' : ($status === \App\Enums\ProposalStatus::Submitted ? 'current' : '') }}">
                                    <div class="timeline__label">Under review</div>
                                    <div class="timeline__meta">Adviser and chair evaluate the title</div>
                                </li>
                                <li data-state="{{ in_array($status, [\App\Enums\ProposalStatus::Approved, \App\Enums\ProposalStatus::Rejected], true) ? 'done' : ($status === \App\Enums\ProposalStatus::UnderReview ? 'current' : '') }}">
                                    <div class="timeline__label">Decision</div>
                                    <div class="timeline__meta">
                                        {{ $proposal->decided_at?->format('j M Y') ?? 'Pending' }}
                                    </div>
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
                <section class="card">
                    <div class="card__head">
                        <h2>Group</h2>
                    </div>
                    <div class="card__body">
                        <div class="row row--between">
                            <span class="small muted">Group code</span>
                            <span class="mono">{{ $group->code }}</span>
                        </div>
                        <div class="row row--between mt-1">
                            <span class="small muted">Program</span>
                            <span>{{ $group->program?->code }}</span>
                        </div>
                        <div class="row row--between mt-1">
                            <span class="small muted">Leader</span>
                            <span>{{ $group->leader?->user?->name }}</span>
                        </div>
                        <div class="row row--between mt-1">
                            <span class="small muted">Status</span>
                            <span class="badge badge--plain badge--{{ $group->status->tone() }}">{{ $group->status->label() }}</span>
                        </div>

                        <hr class="rule">

                        <div class="small muted">Adviser</div>
                        @if ($group->adviser)
                            <div style="font-weight: 600;">{{ $group->adviser->user?->name }}</div>
                            <div class="small muted">{{ $group->adviser->academic_rank ?? 'Faculty' }}</div>
                        @else
                            <div class="small text-warning">Not yet assigned by the chair</div>
                        @endif
                    </div>
                </section>

                <section class="card">
                    <div class="card__head">
                        <h2>How vetting works</h2>
                    </div>
                    <div class="card__body">
                        <p class="small mb-2">
                            On submit, your title is compared with every stored proposal using
                            three measures. A close match is refused before the chair ever
                            sees it.
                        </p>
                        <p class="small muted mb-0">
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
