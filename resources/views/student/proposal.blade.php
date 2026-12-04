@extends('layouts.app')

@section('title', 'My proposal')
@section('eyebrow', $group?->academicTerm?->label() ?? 'No active term')

@section('content')
    @php
        $submissionOpen = $group?->academicTerm?->isSubmissionOpen() ?? false;
        $submissionReason = $group?->academicTerm?->submissionWindowReason();
    @endphp

    @if ($group === null)
        <div class="page-head">
            <div class="page-head__text">
                <h1>No group on record</h1>
                <p class="page-head__lede">
                    A proposal belongs to a group, and group leadership is recorded by the
                    department. Ask your chair to confirm the roster for the active term.
                </p>
            </div>
        </div>

        <section class="card">
            <div class="empty">
                <h3>Nothing to edit yet</h3>
                <p>Once your group is registered for this term, the proposal editor appears here.</p>
                <a class="btn btn--ghost" href="{{ route('dashboard') }}">Back to dashboard</a>
            </div>
        </section>
    @else
        <div class="page-head">
            <div class="page-head__text">
                <h1>{{ $proposal ? 'Edit your proposal' : 'Write your proposal' }}</h1>
                <p class="page-head__lede">
                    {{ $group->code }} · {{ $group->program?->code }}
                    @if ($group->adviser)
                        · advised by {{ $group->adviser->user?->name }}
                    @endif
                </p>
            </div>
            <div class="page-head__actions">
                @if ($proposal)
                    <x-status :status="$proposal->status" />
                @endif
            </div>
        </div>

        @if ($proposal?->status === \App\Enums\ProposalStatus::Revision)
            <div class="alert alert--warning">
                <x-icon name="alert" />
                <div class="alert__body">
                    <div class="alert__title">The chair returned this for revision</div>
                    <div>{{ $proposal->decision_notes ?: 'Make the requested changes, then submit again.' }}</div>
                </div>
            </div>
        @elseif ($proposal?->status === \App\Enums\ProposalStatus::Rejected)
            <div class="alert alert--danger">
                <x-icon name="alert" />
                <div class="alert__body">
                    <div class="alert__title">This proposal was not approved</div>
                    <div>{{ $proposal->decision_notes ?: 'No reason was recorded.' }}</div>
                </div>
            </div>
        @elseif ($proposal?->status === \App\Enums\ProposalStatus::Approved)
            <div class="alert alert--success">
                <x-icon name="check" />
                <div class="alert__body">
                    <div class="alert__title">Approved</div>
                    <div>The title is cleared. The record stays here as the agreed version.</div>
                </div>
            </div>
        @endif

        @if ($proposal && ! $proposal->isEditable())
            <div class="alert alert--info">
                <x-icon name="clock" />
                <div class="alert__body">
                    A submitted proposal is evidence, so its text is locked while it is under
                    review. The chair can return it for revision if something needs to change.
                </div>
            </div>
        @endif

        @if ($proposal && $proposal->isEditable())
            @if (! $submissionOpen)
                <div class="alert alert--danger">
                    <x-icon name="alert-triangle" />
                    <div class="alert__body">
                        <div class="alert__title">Submissions are closed</div>
                        <div>{{ $submissionReason }}</div>
                    </div>
                </div>
            @elseif ($submissionReason)
                <div class="alert alert--warning">
                    <x-icon name="clock" />
                    <div class="alert__body">
                        <div class="alert__title">Submission window open</div>
                        <div>{{ $submissionReason }}</div>
                    </div>
                </div>
            @endif
        @endif

        <div class="grid grid--sidebar">
            <section class="card">
                <div class="card__head">
                    <h2>Title and abstract</h2>
                </div>
                <div class="card__body">
                    <form
                        method="POST"
                        action="{{ $proposal ? route('student.proposal.update', $proposal) : route('student.proposal.store') }}"
                        data-similarity-form
                        data-readiness-form
                        data-similarity-endpoint="{{ route('student.similarity.preview') }}"
                        data-block-threshold="{{ (float) config('thesishub.block_threshold') }}"
                    >
                        @csrf
                        @if ($proposal)
                            @method('PUT')
                        @endif

                        <div class="field">
                            <label class="field__label" for="title">Proposal title</label>
                            <input
                                class="input"
                                id="title"
                                name="title"
                                type="text"
                                value="{{ old('title', $proposal?->title) }}"
                                minlength="10"
                                maxlength="255"
                                required
                                data-similarity-input
                                @if ($proposal && ! $proposal->isEditable()) readonly @endif
                                @error('title') aria-invalid="true" @enderror
                            >
                            <div class="field__hint">
                                Be specific. "Barangay Resident Profiling and Certificate Issuance System"
                                is checkable; "A Web System" is not.
                            </div>
                            @error('title')<div class="field__error">{{ $message }}</div>@enderror
                        </div>

                        @if ($proposal && $proposal->isEditable())
                            <div data-similarity-panel aria-live="polite"></div>
                        @endif

                        <div class="field">
                            <label class="field__label" for="abstract">Abstract</label>
                            <textarea
                                class="textarea"
                                id="abstract"
                                name="abstract"
                                minlength="150"
                                maxlength="5000"
                                required
                                @if ($proposal && ! $proposal->isEditable()) readonly @endif
                                @error('abstract') aria-invalid="true" @enderror
                            >{{ old('abstract', $proposal?->abstract) }}</textarea>
                            <div class="field__hint">
                                <span data-counter-for="abstract" data-min="150"></span>
                                · State the problem, who it affects, and what the system will do.
                            </div>
                            @error('abstract')<div class="field__error">{{ $message }}</div>@enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="specialization_id">Track</label>
                            <select
                                class="select"
                                id="specialization_id"
                                name="specialization_id"
                                required
                                @if ($proposal && ! $proposal->isEditable()) disabled @endif
                            >
                                <option value="">Choose a track…</option>
                                @foreach ($specializations as $specialization)
                                    <option
                                        value="{{ $specialization->id }}"
                                        @selected((int) old('specialization_id', $proposal?->specialization_id) === $specialization->id)
                                    >
                                        {{ $specialization->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('specialization_id')<div class="field__error">{{ $message }}</div>@enderror
                        </div>

                        @if ($proposal === null || $proposal->isEditable())
                            <div class="form-actions">
                                <button class="btn" type="submit">
                                    {{ $proposal ? 'Save changes' : 'Save draft' }}
                                </button>
                                <span class="small muted">Nothing is visible to the chair until you submit.</span>
                            </div>
                        @endif
                    </form>

                    @if ($proposal && $proposal->isEditable())
                        <hr class="rule">

                        <form
                            method="POST"
                            action="{{ route('student.proposal.submit', $proposal) }}"
                            data-confirm="Submit this title for review? It will be checked against the archive and locked while the chair decides."
                        >
                            @csrf
                            <div class="row row--between">
                                <div>
                                    <div style="font-weight: 600;">Ready to submit?</div>
                                    <div class="small muted">
                                        The archive check runs again on submit. A close match is refused here, not later.
                                    </div>
                                </div>
                                <button class="btn" type="submit">
                                    Submit for review
                                    <x-icon name="arrow-right" :size="15" />
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </section>

            <div class="stack">
                @php
                    $readinessChecks = [
                        'title' => $proposal !== null && mb_strlen($proposal->title) >= 20 && count(preg_split('/\s+/', trim($proposal->title))) >= 4,
                        'abstract' => $proposal !== null && mb_strlen($proposal->abstract) >= 150,
                        'track' => $proposal?->specialization_id !== null,
                        'match' => ! $matches->contains(fn ($match) => $match->isBlocking()),
                    ];
                    $readinessScore = (int) round((collect($readinessChecks)->filter()->count() / count($readinessChecks)) * 100);
                @endphp

                <section class="card" data-readiness>
                    <div class="card__head">
                        <h2>Draft readiness</h2>
                        <div class="spacer"></div>
                        <span class="badge badge--plain badge--{{ $readinessScore >= 100 ? 'success' : ($readinessScore >= 50 ? 'warning' : 'neutral') }}">{{ $readinessScore }}%</span>
                    </div>
                    <div class="card__body">
                        <div class="readiness__score">
                            <span class="readiness__value" data-readiness-value>{{ $readinessScore }}</span>
                            <span class="readiness__of">out of 100</span>
                        </div>
                        <div class="meter mb-2">
                            <div class="meter__fill {{ $readinessScore >= 100 ? 'meter__fill--success' : ($readinessScore >= 50 ? '' : 'meter__fill--warning') }}" style="width: {{ $readinessScore }}%;" data-readiness-meter></div>
                        </div>

                        <ul class="checklist">
                            <li class="checklist__item" data-check="title" data-done="{{ $readinessChecks['title'] ? 'true' : 'false' }}">
                                <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                Specific title (at least 4 words)
                            </li>
                            <li class="checklist__item" data-check="abstract" data-done="{{ $readinessChecks['abstract'] ? 'true' : 'false' }}">
                                <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                Abstract of at least 150 characters
                            </li>
                            <li class="checklist__item" data-check="track" data-done="{{ $readinessChecks['track'] ? 'true' : 'false' }}">
                                <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                Track selected
                            </li>
                            <li class="checklist__item" data-check="match" data-done="{{ $readinessChecks['match'] ? 'true' : 'false' }}">
                                <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                No blocking archive match
                            </li>
                        </ul>
                    </div>
                </section>

                @if ($proposal)
                    <section class="card">
                        <div class="card__head">
                            <h2>Stored matches</h2>
                            <div class="spacer"></div>
                            @if ($proposal->similarity_score !== null)
                                <span class="mono {{ $proposal->similarity_score >= (float) config('thesishub.block_threshold') ? 'text-danger' : 'muted' }}">
                                    {{ number_format($proposal->similarity_score * 100, 0) }}%
                                </span>
                            @endif
                        </div>
                        <div class="card__body">
                            @include('partials.matches', ['matches' => $matches])
                        </div>
                    </section>

                    <section class="card">
                        <div class="card__head">
                            <h2>Comments</h2>
                        </div>
                        <div class="card__body">
                            @include('student.proposals._comments', ['proposal' => $proposal])
                        </div>
                    </section>

                    <section class="card">
                        <div class="card__head">
                            <h2>Attachments</h2>
                        </div>
                        <div class="card__body">
                            @include('student.proposals._attachments', ['proposal' => $proposal])
                        </div>
                    </section>
                @endif

                <section class="card">
                    <div class="card__head">
                        <h2>What gets checked</h2>
                    </div>
                    <div class="card__body">
                        <p class="small mb-2">
                            Every submission is compared against the department archive using
                            three measures:
                        </p>
                        <ul class="small" style="margin: 0 0 14px; padding-left: 18px; color: var(--ink-2);">
                            <li><strong>Word overlap</strong> — distinct words shared with an existing title.</li>
                            <li><strong>Character similarity</strong> — catches respellings and word variants.</li>
                            <li><strong>Weighted keyword overlap</strong> — repetition counts for more.</li>
                        </ul>
                        <p class="small muted mb-0">
                            At or above
                            {{ number_format((float) config('thesishub.block_threshold') * 100, 0) }}%
                            the submission is refused. Between
                            {{ number_format((float) config('thesishub.warn_threshold') * 100, 0) }}%
                            and that line, it is recorded as an overlap for the chair to judge.
                        </p>
                    </div>
                </section>

                <section class="card">
                    <div class="card__head">
                        <h2>Group</h2>
                    </div>
                    <div class="card__body">
                        <div class="row row--between">
                            <span class="small muted">Code</span>
                            <span class="mono">{{ $group->code }}</span>
                        </div>
                        <div class="row row--between mt-1">
                            <span class="small muted">Leader</span>
                            <span>{{ $group->leader?->user?->name }}</span>
                        </div>
                        <div class="row row--between mt-1">
                            <span class="small muted">Adviser</span>
                            <span>{{ $group->adviser?->user?->name ?? 'Not assigned' }}</span>
                        </div>
                        <div class="row row--between mt-1">
                            <span class="small muted">Version</span>
                            <span class="mono">{{ $proposal?->version ?? '—' }}</span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    @endif
@endsection
