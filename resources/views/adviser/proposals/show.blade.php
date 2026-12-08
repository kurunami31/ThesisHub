@extends('layouts.app')

@section('title', 'Proposal review')
@section('eyebrow', $proposal->group?->academicTerm?->label() ?? 'Proposal')

@section('content')
<div class="page-container">
    {{-- Page Header --}}
    <header class="page-header">
        <a href="{{ route('adviser.advisees.index') }}" class="page-header__back">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Back to your advisees
        </a>

        <div class="page-header__meta-row">
            <x-status :status="$proposal->status" class="page-header__status" />
            <span class="page-header__eyebrow">{{ $proposal->group?->code }} · v{{ $proposal->version }}</span>
        </div>

        <h1 class="page-header__title">{{ $proposal->title }}</h1>
        <p class="page-header__description">
            {{ $proposal->specialization?->name ?? 'No track set' }}
            · {{ $proposal->group?->leader?->user?->name }}
        </p>
    </header>

    {{-- Page Grid --}}
    <div class="page-grid" data-mobile-order="decision,abstract,archive,attachments,submission,part">
        {{-- MAIN COLUMN --}}
        <div class="page-grid__main">
            {{-- Abstract --}}
            <section class="card" data-order="abstract">
                <div class="card__head">
                    <h2>Abstract</h2>
                </div>
                <div class="card__body">
                    <p style="white-space: pre-line; font-size: 13.5px; line-height: 1.6; color: var(--ink);">{{ $proposal->abstract }}</p>
                </div>
            </section>

            {{-- Archive comparison --}}
            <section class="card" data-order="archive">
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

            {{-- Attachments --}}
            <section class="card" data-order="attachments">
                <div class="card__head">
                    <h2>Attachments</h2>
                </div>
                <div class="card__body">
                    @php
                        $attachments = $proposal->attachments;
                        $canAttach = auth()->user()->can('attach', $proposal);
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
                    @else
                        <div class="empty-state">
                            <svg class="empty-state__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                <polyline points="17 8 12 3 7 8" />
                                <line x1="12" y1="3" x2="12" y2="15" />
                            </svg>
                            <span class="empty-state__title">No attachments yet</span>
                            <span class="empty-state__text">Upload supporting documents for this proposal</span>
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
        </div>

        {{-- SIDEBAR COLUMN --}}
        <aside class="page-grid__sidebar">
            <div class="page-grid__sidebar-inner">
                {{-- Chair's decision --}}
                @if ($proposal->decided_at !== null)
                    <section class="card" data-order="decision">
                        <div class="card__head">
                            <h2>Chair's decision</h2>
                        </div>
                        <div class="card__body">
                            <dl class="dl dl--stacked">
                                <div class="dl__row">
                                    <dt>Outcome</dt>
                                    <dd><x-status :status="$proposal->status" class="badge badge--status" /></dd>
                                </div>
                                <div class="dl__row">
                                    <dt>Decided by</dt>
                                    <dd>{{ $proposal->decidedBy?->name ?? 'Unknown' }}</dd>
                                </div>
                                <div class="dl__row">
                                    <dt>Decided on</dt>
                                    <dd class="mono">{{ $proposal->decided_at->format('j M Y') }}</dd>
                                </div>
                            </dl>

                            @if ($proposal->decision_notes)
                                <hr class="rule" style="margin: 14px 0;">
                                <p style="white-space: pre-line; font-size: 13.5px; line-height: 1.6; color: var(--ink); margin: 0;">{{ $proposal->decision_notes }}</p>
                            @endif
                        </div>
                    </section>
                @endif

                {{-- Submission --}}
                <section class="card" data-order="submission">
                    <div class="card__head">
                        <h2>Submission</h2>
                    </div>
                    <div class="card__body">
                        <dl class="dl dl--stacked">
                            <div class="dl__row">
                                <dt>Group</dt>
                                <dd class="mono">{{ $proposal->group?->code }}</dd>
                            </div>
                            <div class="dl__row">
                                <dt>Leader</dt>
                                <dd>{{ $proposal->group?->leader?->user?->name ?? '—' }}</dd>
                            </div>
                            <div class="dl__row">
                                <dt>Program</dt>
                                <dd>{{ $proposal->group?->program?->code }}</dd>
                            </div>
                            <div class="dl__row">
                                <dt>Submitted</dt>
                                <dd class="mono">{{ $proposal->submitted_at?->format('j M Y') ?? 'Not submitted' }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                {{-- Your part - compact info callout --}}
                <div class="callout" data-order="part">
                    <svg class="callout__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                    <div class="callout__body">
                        <p class="callout__text" style="margin: 0;">
                            You can open a submitted proposal for review and add your judgement in person. The approve, reject, and return-for-revision actions belong to the chair, so the decision is never one person's alone.
                        </p>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
document.addEventListener('DOMContentLoaded', () => {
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

    // Mobile ordering: reorder cards based on data-order attribute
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
            // Reset order on desktop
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