@extends('layouts.app')

@section('title', 'Proposal review')
@section('eyebrow', $proposal->group?->academicTerm?->label() ?? 'Proposal')

@section('content')
    <p class="small mb-2">
        <a href="{{ route('adviser.advisees.index') }}">&larr; Back to your advisees</a>
    </p>

    <div class="page-head">
        <div class="page-head__text">
            <div class="row mb-1">
                <x-status :status="$proposal->status" />
                <span class="mono small muted">{{ $proposal->group?->code }} · v{{ $proposal->version }}</span>
            </div>
            <h1>{{ $proposal->title }}</h1>
            <p class="page-head__lede">
                {{ $proposal->specialization?->name ?? 'No track set' }}
                · {{ $proposal->group?->leader?->user?->name }}
            </p>
        </div>

        <div class="page-head__actions">
            @if ($proposal->status === \App\Enums\ProposalStatus::Submitted)
                <form method="POST" action="{{ route('adviser.proposals.review', $proposal) }}">
                    @csrf
                    <button class="btn" type="submit">
                        <x-icon name="clock" :size="15" />
                        Start review
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid--sidebar">
        <div class="stack">
            <section class="card">
                <div class="card__head">
                    <h2>Abstract</h2>
                </div>
                <div class="card__body">
                    <p style="white-space: pre-line;">{{ $proposal->abstract }}</p>
                </div>
            </section>

            <section class="card">
                <div class="card__head">
                    <h2>Archive comparison</h2>
                    <div class="spacer"></div>
                    @if ($proposal->similarity_score !== null)
                        <span class="mono {{ $proposal->similarity_score >= (float) config('thesishub.block_threshold') ? 'text-danger' : 'muted' }}">
                            highest {{ number_format($proposal->similarity_score * 100, 0) }}%
                        </span>
                    @endif
                </div>
                <div class="card__body">
                    @include('partials.matches', ['matches' => $proposal->matches->sortByDesc('score')])
                </div>
            </section>

            @if ($proposal->decided_at !== null)
                <section class="card">
                    <div class="card__head">
                        <h2>Chair's decision</h2>
                    </div>
                    <div class="card__body">
                        <div class="row row--between">
                            <span class="small muted">Outcome</span>
                            <x-status :status="$proposal->status" />
                        </div>
                        <div class="row row--between mt-1">
                            <span class="small muted">Decided by</span>
                            <span>{{ $proposal->decidedBy?->name ?? 'Unknown' }}</span>
                        </div>
                        <div class="row row--between mt-1">
                            <span class="small muted">Decided on</span>
                            <span>{{ $proposal->decided_at->format('j M Y') }}</span>
                        </div>
                        @if ($proposal->decision_notes)
                            <hr class="rule">
                            <p class="small mb-0" style="white-space: pre-line;">{{ $proposal->decision_notes }}</p>
                        @endif
                    </div>
                </section>
            @endif
        </div>

            <section class="card">
                <div class="card__head">
                    <h2>Attachments</h2>
                </div>
                <div class="card__body">
                    @include('chair.proposals._attachments', ['proposal' => $proposal])
                </div>
            </section>
        </div>

        <div class="stack">
            <section class="card">
                <div class="card__head">
                    <h2>Submission</h2>
                </div>
                <div class="card__body">
                    <div class="row row--between">
                        <span class="small muted">Group</span>
                        <span class="mono">{{ $proposal->group?->code }}</span>
                    </div>
                    <div class="row row--between mt-1">
                        <span class="small muted">Leader</span>
                        <span>{{ $proposal->group?->leader?->user?->name ?? '—' }}</span>
                    </div>
                    <div class="row row--between mt-1">
                        <span class="small muted">Program</span>
                        <span>{{ $proposal->group?->program?->code }}</span>
                    </div>
                    <div class="row row--between mt-1">
                        <span class="small muted">Submitted</span>
                        <span class="small">{{ $proposal->submitted_at?->format('j M Y') ?? 'Not submitted' }}</span>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card__head">
                    <h2>Your part</h2>
                </div>
                <div class="card__body">
                    <p class="small mb-0">
                        You can open a submitted proposal for review and add your judgement
                        in person. The approve, reject, and return-for-revision buttons belong
                        to the chair, so the decision is never one person's alone.
                    </p>
                </div>
            </section>
        </div>
    </div>
@endsection
