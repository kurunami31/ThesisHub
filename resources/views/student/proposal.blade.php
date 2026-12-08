@extends('layouts.app')

@section('title', 'My proposal')
@section('eyebrow', $group?->academicTerm?->label() ?? 'No active term')

@section('content')
@if ($group === null)
    <div class="page-container">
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
            <div class="empty-state">
                <h3>Nothing to edit yet</h3>
                <p>Once your group is registered for this term, the proposal editor appears here.</p>
                <a class="btn btn--ghost" href="{{ route('dashboard') }}">Back to dashboard</a>
            </div>
        </section>
    </div>
@else
<div class="page-container">
    {{-- Page Header --}}
    <header class="page-header">
        <div class="page-header__meta-row">
            <h1 class="page-header__title">{{ $proposal ? 'Edit your proposal' : 'Write your proposal' }}</h1>
            <div class="page-header__status">
                @if ($proposal)
                    <x-status :status="$proposal->status" class="badge badge--status" />
                @endif
            </div>
        </div>
        <p class="page-header__meta page-header__eyebrow">{{ $group->code }} · {{ $group->program?->code }} @if ($group->adviser) · advised by {{ $group->adviser->user?->name }} @endif</p>
        <p class="page-header__description">Nothing is visible to the chair until you submit.</p>
    </header>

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

    @if ($proposal && $proposal->isEditable())
        @php
            $readinessChecks = [
                'title' => $proposal !== null && mb_strlen($proposal->title) >= 20 && count(preg_split('/\s+/', trim($proposal->title))) >= 4,
                'abstract' => $proposal !== null && mb_strlen($proposal->abstract) >= 150,
                'track' => $proposal?->specialization_id !== null,
                'match' => ! $matches->contains(fn ($match) => $match->isBlocking()),
            ];
            $readinessScore = (int) round((collect($readinessChecks)->filter()->count() / count($readinessChecks)) * 100);
        @endphp

        <div class="page-grid" data-mobile-order="readiness,title,archive,attachments,comments,group,whatgetschecked">
            {{-- MAIN COLUMN --}}
            <div class="page-grid__main">
                {{-- Title and abstract (form card) --}}
                <section class="card card--form" data-order="title">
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
                                    style="min-height: 180px;"
                                    @if ($proposal && ! $proposal->isEditable()) readonly @endif
                                    @error('abstract') aria-invalid="true" @enderror
                                >{{ old('abstract', $proposal?->abstract) }}</textarea>
                                <div class="field__hint">
                                    <div class="counter-row" id="abstract-counter-row">
                                        <span class="counter-row__counter" id="abstract-counter-label" data-state="pending">0 / 150 characters</span>
                                        <span class="counter-row__text">State the problem, who it affects, and what the system will do.</span>
                                    </div>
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
                                <div class="card__foot">
                                    <div class="form-actions">
                                        <button class="btn btn--primary" type="submit">
                                            {{ $proposal ? 'Save changes' : 'Save draft' }}
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </form>
                    </div>
                </section>

                {{-- Attachments --}}
                <section class="card attachments-card" data-order="attachments">
                    <div class="card__head">
                        <h2>Attachments</h2>
                    </div>
                    <div class="card__body">
                        @php
                            $attachments = $proposal->attachments;
                            $canAttach = auth()->user()->can('attach', $proposal) && $proposal->isEditable();
                        @endphp

                        @if ($attachments->isNotEmpty())
                            <div class="attachments-list">
                                @foreach ($attachments as $attachment)
                                    <article class="attachment-item">
                                        <div class="attachment-item__icon" aria-hidden="true">
                                            @if (str_starts_with($attachment->mime_type, 'application/pdf'))
                                                <x-icon name="file-text" :size="18" />
                                            @elseif (str_contains($attachment->mime_type, 'word'))
                                                <x-icon name="file" :size="18" />
                                            @else
                                                <x-icon name="file" :size="18" />
                                            @endif
                                        </div>
                                        <div class="attachment-item__info">
                                            <div class="attachment-item__name">{{ $attachment->original_name }}</div>
                                            <div class="attachment-item__meta">
                                                <span>v{{ $attachment->version }}</span>
                                                <span class="text-muted mx-1">·</span>
                                                <span>{{ number_format($attachment->size_bytes / 1024, 1) }} KB</span>
                                                <span class="text-muted mx-1">·</span>
                                                <span>{{ $attachment->created_at->diffForHumans() }}</span>
                                                @if ($attachment->uploader)
                                                    <span class="text-muted mx-1">·</span>
                                                    <span>by {{ $attachment->uploader->name }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="attachment-item__actions">
                                            <a href="{{ route('attachments.download', $attachment) }}" class="btn btn--ghost btn--sm">Download</a>
                                            @if (auth()->user()->can('deleteAttachment', $proposal))
                                                <form method="POST" action="{{ route('attachments.destroy', $attachment) }}" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn--ghost btn--sm btn--danger"
                                                        data-confirm="Delete this attachment?">Delete</button>
                                                </form>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif

                        @if ($canAttach)
                            <div class="dropzone" tabindex="0" role="button" aria-label="Upload attachment">
                                <svg class="dropzone__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                    <polyline points="17 8 12 3 7 8" />
                                    <line x1="12" y1="3" x2="12" y2="15" />
                                </svg>
                                <div class="dropzone__title">Add attachment</div>
                                <p class="dropzone__text">Drag & drop a file here, or click to browse</p>
                                <p class="dropzone__hint">PDF, DOC, DOCX · max 10 MB</p>

                                <form method="POST" action="{{ route('proposals.attachments.store', $proposal) }}" enctype="multipart/form-data" style="display: contents;">
                                    @csrf
                                    <input type="file" id="file" name="file" class="input" accept=".pdf,.doc,.docx" required style="display: none;"
                                        aria-label="Attachment file"
                                        @error('file') aria-invalid="true" @enderror
                                        aria-describedby="{{ $errors->has('file') ? 'file-error' : 'file-hint' }}">
                                    @error('file')
                                        <p id="file-error" class="text-danger text-sm mt-1" role="alert">{{ $message }}</p>
                                    @else
                                        <p id="file-hint" class="text-sm text-muted mt-1">PDF, DOC, DOCX — max 10 MB</p>
                                    @enderror
                                </form>
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Comments --}}
                <section class="card comments-card" data-order="comments">
                    <div class="card__head">
                        <h2>Comments</h2>
                    </div>
                    <div class="card__body">
                        @include('student.proposals._comments', ['proposal' => $proposal])
                    </div>
                </section>
            </div>

            {{-- SIDEBAR COLUMN --}}
            <aside class="page-grid__sidebar">
                <div class="page-grid__sidebar-inner">
                    {{-- Draft readiness + actions --}}
                    <section class="card readiness-card" data-order="readiness">
                        <div class="card__head card__head--no-chevron">
                            <h2>Draft readiness</h2>
                            <div class="spacer"></div>
                            <span class="badge badge--plain badge--{{ $readinessScore >= 100 ? 'success' : ($readinessScore >= 50 ? 'warning' : 'neutral') }}">{{ $readinessScore }}%</span>
                        </div>
                        <div class="card__body">
                            <div class="progress" style="margin-bottom: 16px;" role="progressbar" aria-valuenow="{{ $readinessScore }}" aria-valuemax="100" aria-label="Draft readiness {{ $readinessScore }} percent">
                                <div class="progress__fill {{ $readinessScore >= 100 ? 'progress__fill--success' : ($readinessScore >= 50 ? '' : 'progress__fill--warning') }}" style="width: {{ $readinessScore }}%;" data-readiness-meter></div>
                            </div>

                            <ul class="checklist">
                                <li class="checklist__item" data-check="title" data-done="{{ $readinessChecks['title'] ? 'true' : 'false' }}">
                                    <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                    Specific title (at least 4 words)
                                    <span class="checklist__status checklist__status--done">Done</span>
                                    <span class="checklist__status checklist__status--pending">Missing</span>
                                </li>
                                <li class="checklist__item" data-check="abstract" data-done="{{ $readinessChecks['abstract'] ? 'true' : 'false' }}">
                                    <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                    Abstract of at least 150 characters
                                    <span class="checklist__status checklist__status--done">Done</span>
                                    <span class="checklist__status checklist__status--pending">Missing</span>
                                </li>
                                <li class="checklist__item" data-check="track" data-done="{{ $readinessChecks['track'] ? 'true' : 'false' }}">
                                    <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                    Track selected
                                    <span class="checklist__status checklist__status--done">Done</span>
                                    <span class="checklist__status checklist__status--pending">Missing</span>
                                </li>
                                <li class="checklist__item" data-check="match" data-done="{{ $readinessChecks['match'] ? 'true' : 'false' }}">
                                    <span class="checklist__box" aria-hidden="true"><x-icon name="check" :size="10" /></span>
                                    No blocking archive match
                                    <span class="checklist__status checklist__status--done">Done</span>
                                    <span class="checklist__status checklist__status--pending">Missing</span>
                                </li>
                            </ul>

                            <hr class="rule" style="margin: 16px 0;">

                            {{-- Actions --}}
                            <div class="card__foot">
                                <div class="form-actions">
                                    <form
                                        method="POST"
                                        action="{{ route('student.proposal.submit', $proposal) }}"
                                        data-confirm="Submit this title for review? It will be checked against the archive and locked while the chair decides."
                                    >
                                        @csrf
                                        <button class="btn btn--primary btn--block" type="submit" {{ $readinessScore < 100 ? 'disabled aria-disabled="true"' : '' }}>
                                            Submit for review
                                            <x-icon name="arrow-right" :size="15" />
                                        </button>
                                    </form>
                                    <form
                                        method="POST"
                                        action="{{ route('student.proposal.update', $proposal) }}"
                                    >
                                        @csrf
                                        @method('PUT')
                                        <button class="btn btn--secondary btn--block" type="submit">
                                            Save changes
                                        </button>
                                    </form>
                                    <p class="readiness-hint">
                                        The archive check runs again on submit. A close match is refused here, not later.
                                    </p>
                                    @if ($readinessScore < 100)
                                        <div class="submit-disabled-reason" role="alert" aria-live="polite">
                                            @php
                                                $missing = [];
                                                if (! $readinessChecks['title']) $missing[] = 'specific title (at least 4 words)';
                                                if (! $readinessChecks['abstract']) $missing[] = 'abstract of at least 150 characters';
                                                if (! $readinessChecks['track']) $missing[] = 'track selected';
                                                if (! $readinessChecks['match']) $missing[] = 'no blocking archive match';
                                            @endphp
                                            Add {{ implode(', ', $missing) }} to submit.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Stored matches --}}
                    <section class="card" data-order="archive">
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

                    {{-- Group --}}
                    <section class="card" data-order="group">
                        <div class="card__head">
                            <h2>Group</h2>
                        </div>
                        <div class="card__body">
                            <dl class="dl">
                                <div class="dl__row">
                                    <dt>Code</dt>
                                    <dd class="mono">{{ $group->code }}</dd>
                                </div>
                                <div class="dl__row">
                                    <dt>Leader</dt>
                                    <dd>{{ $group->leader?->user?->name }}</dd>
                                </div>
                                <div class="dl__row">
                                    <dt>Adviser</dt>
                                    <dd class="{{ ! $group->adviser ? 'text-warning' : '' }}">{{ $group->adviser?->user?->name ?? 'Not assigned' }}</dd>
                                </div>
                                <div class="dl__row">
                                    <dt>Version</dt>
                                    <dd class="mono">{{ $proposal?->version ?? '—' }}</dd>
                                </div>
                            </dl>
                        </div>
                    </section>

                    {{-- What gets checked - accordion --}}
                    <section class="card" data-order="whatgetschecked">
                        <button class="accordion__trigger" aria-expanded="false" aria-controls="what-gets-checked">
                            <span>What gets checked</span>
                            <svg class="accordion__chevron" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="accordion__content" id="what-gets-checked" role="region" hidden>
                            <p class="small mb-2" style="font-size: 13px; color: var(--ink-2);">
                                Every submission is compared against the department archive using
                                three measures:
                            </p>
                            <ul class="small" style="margin: 0 0 14px; padding-left: 18px; color: var(--ink-2);">
                                <li><strong>Word overlap</strong> — distinct words shared with an existing title.</li>
                                <li><strong>Character similarity</strong> — catches respellings and word variants.</li>
                                <li><strong>Weighted keyword overlap</strong> — repetition counts for more.</li>
                            </ul>
                            <p class="small muted mb-0" style="font-size: 12px;">
                                At or above
                                {{ number_format((float) config('thesishub.block_threshold') * 100, 0) }}%
                                the submission is refused. Between
                                {{ number_format((float) config('thesishub.warn_threshold') * 100, 0) }}%
                                and that line, it is recorded as an overlap for the chair to judge.
                            </p>
                        </div>
                    </section>
                </div>
            </aside>
        </div>

        {{-- Sticky bottom bar for mobile --}}
        <div class="sticky-bottom-bar" aria-hidden="true">
            <div class="sticky-bottom-bar__actions">
                <form
                    method="POST"
                    action="{{ route('student.proposal.submit', $proposal) }}"
                    data-confirm="Submit this title for review? It will be checked against the archive and locked while the chair decides."
                >
                    @csrf
                    <button class="btn btn--primary btn--block" type="submit" {{ $readinessScore < 100 ? 'disabled aria-disabled="true"' : '' }}>
                        Submit for review
                        <x-icon name="arrow-right" :size="15" />
                    </button>
                </form>
                <form
                    method="POST"
                    action="{{ route('student.proposal.update', $proposal) }}"
                >
                    @csrf
                    @method('PUT')
                    <button class="btn btn--secondary btn--block" type="submit">
                        Save changes
                    </button>
                </form>
                <p class="sticky-bottom-bar__hint">
                    The archive check runs again on submit. A close match is refused here, not later.
                </p>
            </div>
        </div>
    @endif
</div>
@endif
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
document.addEventListener('DOMContentLoaded', () => {
    // Abstract character counter with progress
    const abstractInput = document.getElementById('abstract');
    const counterLabel = document.getElementById('abstract-counter-label');

    if (abstractInput && counterLabel) {
        const updateCounter = () => {
            const len = abstractInput.value.length;
            const pct = Math.min((len / 150) * 100, 100);
            counterLabel.textContent = `${len} / 150 characters`;

            // Update data-state for visual feedback
            if (len >= 150) {
                counterLabel.dataset.state = 'success';
            } else if (len > 0) {
                counterLabel.dataset.state = 'error';
            } else {
                counterLabel.dataset.state = 'pending';
            }
        };
        abstractInput.addEventListener('input', updateCounter);
        updateCounter();
    }

    // Dropzone handling
    const dropzone = document.querySelector('.dropzone');
    const fileInput = document.getElementById('file');

    if (dropzone && fileInput) {
        ['dragenter', 'dragover'].forEach(evt => {
            dropzone.addEventListener(evt, e => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('drag-active');
            });
        });

        ['dragleave', 'dragend', 'drop'].forEach(evt => {
            dropzone.addEventListener(evt, e => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('drag-active');
            });
        });

        dropzone.addEventListener('drop', e => {
            const files = e.dataTransfer.files;
            if (files.length) {
                fileInput.files = files;
                const event = new Event('change', { bubbles: true });
                fileInput.dispatchEvent(event);
            }
        });

        dropzone.addEventListener('click', () => fileInput.click());
        dropzone.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                fileInput.click();
            }
        });

        fileInput.addEventListener('change', () => {
            if (fileInput.files.length) {
                const form = fileInput.closest('form');
                if (form) form.requestSubmit();
            }
        });
    }

    // Mobile ordering
    const applyMobileOrder = () => {
        if (window.matchMedia('(max-width: 900px)').matches) {
            const grid = document.querySelector('.page-grid');
            if (!grid) return;

            const orderAttr = grid.dataset.mobileOrder;
            if (!orderAttr) return;

            const order = orderAttr.split(',').map(s => s.trim());
            const main = grid.querySelector('.page-grid__main');
            const sidebar = grid.querySelector('.page-grid__sidebar-inner');

            order.forEach((name, i) => {
                const mainCard = main?.querySelector(`[data-order="${name}"]`);
                const sidebarCard = sidebar?.querySelector(`[data-order="${name}"]`);
                const card = mainCard || sidebarCard;
                if (card) {
                    card.style.order = i + 1;
                }
            });
        } else {
            document.querySelectorAll('[data-order]').forEach(el => {
                el.style.order = '';
            });
        }
    };

    applyMobileOrder();
    window.addEventListener('resize', applyMobileOrder);

    // Collapsible card/accordion handling
    document.querySelectorAll('.card--collapsible .card__head, .accordion__trigger').forEach(trigger => {
        trigger.addEventListener('click', () => {
            const parent = trigger.closest('.card--collapsible, .accordion');
            if (!parent) return;
            const expanded = parent.getAttribute('aria-expanded') === 'true';
            parent.setAttribute('aria-expanded', !expanded);
        });
    });
});
</script>
@endpush