@extends('layouts.app')

@section('title', 'Proposal detail')
@section('eyebrow', $proposal->group?->academicTerm?->label() ?? 'Proposal')

@section('content')
    <p class="small mb-2">
        <a href="{{ route('chair.proposals.index') }}">&larr; Back to the review queue</a>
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
                · {{ $proposal->group?->program?->name }}
            </p>
        </div>

        <div class="page-head__actions">
            @if ($proposal->status === \App\Enums\ProposalStatus::Submitted)
                <form method="POST" action="{{ route('chair.proposals.review', $proposal) }}">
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

            @can('decide', $proposal)
                <section class="card">
                    <div class="card__head">
                        <h2>Record a decision</h2>
                    </div>
                    <div class="card__body">
                        <p class="small muted">
                            A rejection or a return for revision needs a reason. The group
                            sees the note, and the decision is stored against your account.
                        </p>

                        <form method="POST" action="{{ route('chair.proposals.decide', $proposal) }}">
                            @csrf

                            <div class="field">
                                <label class="field__label" for="decision">Decision</label>
                                <select class="select" id="decision" name="decision" required>
                                    <option value="">Choose…</option>
                                    <option value="approved" @selected(old('decision') === 'approved')>Approve</option>
                                    <option value="revision" @selected(old('decision') === 'revision')>Return for revision</option>
                                    <option value="rejected" @selected(old('decision') === 'rejected')>Reject</option>
                                </select>
                            </div>

                            <div class="field">
                                <label class="field__label" for="notes">Notes to the group</label>
                                <textarea
                                    class="textarea"
                                    id="notes"
                                    name="notes"
                                    rows="5"
                                    placeholder="What needs to change, or why the title is approved."
                                >{{ old('notes') }}</textarea>
                                <div class="field__hint">Required when rejecting or returning for revision.</div>
                            </div>

                            <div class="form-actions">
                                <button class="btn" type="submit">Save decision</button>
                            </div>
                        </form>
                    </div>
                </section>
            @endcan

            @if ($proposal->decided_at !== null)
                <section class="card">
                    <div class="card__head">
                        <h2>Recorded decision</h2>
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
                            <span>{{ $proposal->decided_at->format('j M Y, g:i a') }}</span>
                        </div>
                        @if ($proposal->decision_notes)
                            <hr class="rule">
                            <p class="small mb-0" style="white-space: pre-line;">{{ $proposal->decision_notes }}</p>
                        @endif
                    </div>
                </section>
            @endif

            <section class="card">
                <div class="card__head">
                    <h2>Comments</h2>
                </div>
                <div class="card__body">
                    @include('chair.proposals._comments', ['proposal' => $proposal])
                </div>
            </section>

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
                        <span class="small muted">Adviser</span>
                        <span>{{ $proposal->group?->adviser?->user?->name ?? 'Not assigned' }}</span>
                    </div>

                    <hr class="rule">

                    <div class="row row--between">
                        <span class="small muted">Submitted</span>
                        <span class="small">{{ $proposal->submitted_at?->format('j M Y, g:i a') ?? 'Not submitted' }}</span>
                    </div>
                    <div class="row row--between mt-1">
                        <span class="small muted">Version</span>
                        <span class="mono">{{ $proposal->version }}</span>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card__head">
                    <h2>Why the number matters</h2>
                </div>
                <div class="card__body">
                    <p class="small mb-2">
                        The score is the highest overlap found by the configured algorithm
                        at the moment of submission. It is stored, not recomputed, so the
                        figure you see is the one that was true when the decision was made.
                    </p>
                    <p class="small muted mb-0">
                        At or above {{ number_format((float) config('thesishub.block_threshold') * 100, 0) }}%
                        the system refuses the submission outright. Between
                        {{ number_format((float) config('thesishub.warn_threshold') * 100, 0) }}%
                        and that line, the overlap is flagged for your judgement.
                    </p>
                </div>
            </section>
        </div>
    </div>
@endsection
