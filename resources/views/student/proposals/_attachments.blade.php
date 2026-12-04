@php
    $attachments = $proposal->attachments;
@endphp

@if ($attachments->isNotEmpty())
    <div class="attachments-list">
        @foreach ($attachments as $attachment)
            <article class="attachment-item">
                <div class="attachment-item__icon" aria-hidden="true">
                    @if (str_starts_with($attachment->mime_type, 'application/pdf'))
                        <x-icon name="file-text" />
                    @elseif (str_contains($attachment->mime_type, 'word'))
                        <x-icon name="file" />
                    @else
                        <x-icon name="file" />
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
                                onclick="return confirm('Delete this attachment?')">Delete</button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@else
    <p class="text-muted">No attachments yet.</p>
@endif

@if (auth()->user()->can('attach', $proposal) && $proposal->isEditable())
    <form method="POST" action="{{ route('proposals.attachments.store', $proposal) }}" class="attachment-form mt-4" enctype="multipart/form-data">
        @csrf
        <div class="form-field">
            <label for="file" class="label">Upload attachment (PDF, DOC, DOCX — max 10 MB)</label>
            <input type="file" id="file" name="file" class="input" accept=".pdf,.doc,.docx" required>
            @error('file')
                <p class="text-danger text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="btn btn--primary">Upload</button>
    </form>
@endif