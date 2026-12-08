@php
    $commentUser = auth()->user();
    $canEdit = $commentUser->can('updateComment', $comment);
    $canDelete = $commentUser->can('deleteComment', $comment);
    $isAuthor = $comment->user_id === auth()->id();
    $isPrivate = $comment->is_private;
    $isStaffView = $commentUser->canReviewProposals() || $commentUser->isAdmin();

    // Each role has its own comment routes behind its own middleware. The
    // shared partial must post back through the area the viewer signed in to.
    $commentArea = $commentUser->isStudent() ? 'student' : ($commentUser->isChair() ? 'chair' : 'adviser');
    $commentUpdateTemplate = route($commentArea.'.proposal.comments.update', ['comment' => '__ID__']);
    $commentDestroyRoute = $commentArea.'.proposal.comments.destroy';
@endphp

<div class="comment {{ $isPrivate ? 'comment--private' : '' }}" data-comment-id="{{ $comment->id }}" style="margin-left: {{ $depth * 24 }}px;">
    <header class="comment__header">
        <span class="avatar avatar--sm">{{ $comment->user->initials() }}</span>
        <div class="comment__meta">
            <div class="comment__author">{{ $comment->user->name }}</div>
            <div class="comment__time">
                {{ $comment->created_at->diffForHumans() }}
                @if ($comment->edited_at)
                    <span class="text-muted mx-1">·</span>
                    <span class="text-muted">edited {{ $comment->edited_at->diffForHumans() }}</span>
                @endif
                @if ($isPrivate && $isStaffView)
                    <span class="badge warn badge--sm">Private note</span>
                @endif
            </div>
        </div>
    </header>

    <div class="comment__body">
        {!! nl2br(e($comment->body)) !!}
    </div>

    @if ($canEdit || $canDelete)
        <div class="comment__actions">
            @if ($canEdit)
                <button type="button" class="btn btn--ghost btn--sm edit-comment-btn" data-comment-id="{{ $comment->id }}">Edit</button>
            @endif
            @if ($canDelete)
                <form method="POST" action="{{ route($commentDestroyRoute, $comment) }}" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn--ghost btn--sm btn--danger"
                        data-confirm="Delete this comment?">Delete</button>
                </form>
            @endif
        </div>
    @endif

    @if ($comment->replies->isNotEmpty())
        <div class="comment__replies">
            @foreach ($comment->replies as $reply)
                @include('partials._comment', ['comment' => $reply, 'depth' => $depth + 1])
            @endforeach
        </div>
    @endif

    @if (auth()->user()->can('comment', $comment->proposal))
        <button type="button" class="btn btn--ghost btn--sm reply-btn" data-comment-id="{{ $comment->id }}">Reply</button>

        <form method="POST" action="{{ route('student.proposal.comments.store', $comment->proposal) }}" class="comment-form reply-form hidden" data-reply-form="{{ $comment->id }}">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $comment->id }}">
            <textarea name="body" class="textarea" rows="2" placeholder="Write a reply..." aria-label="Write a reply" required></textarea>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary btn--sm">Reply</button>
                <button type="button" class="btn btn--secondary btn--sm cancel-reply-btn">Cancel</button>
            </div>
        </form>
    @endif
</div>

@push('scripts')
@once
<script nonce="{{ $cspNonce }}">
// Edit comment
document.querySelectorAll('.edit-comment-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const commentId = btn.dataset.commentId;
        const commentEl = document.querySelector(`[data-comment-id="${commentId}"]`);
        const bodyEl = commentEl.querySelector('.comment__body');
        const originalText = bodyEl.textContent.trim();

        bodyEl.innerHTML = `
            <textarea class="textarea" rows="3">${originalText}</textarea>
            <div class="form-actions">
                <button type="button" class="btn btn--primary btn--sm save-edit-btn">Save</button>
                <button type="button" class="btn btn--secondary btn--sm cancel-edit-btn">Cancel</button>
            </div>
        `;

        bodyEl.querySelector('.save-edit-btn').addEventListener('click', () => {
            const newBody = bodyEl.querySelector('textarea').value;
            if (!newBody.trim()) return;

            fetch(@json($commentUpdateTemplate).replace('__ID__', commentId), {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ body: newBody }),
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    bodyEl.innerHTML = nl2br(newBody);
                    commentEl.querySelector('.comment__time').insertAdjacentHTML('beforeend', ' · <span class="text-muted">edited just now</span>');
                }
            });
        });

        bodyEl.querySelector('.cancel-edit-btn').addEventListener('click', () => {
            bodyEl.innerHTML = nl2br(originalText);
        });
    });
});

// Reply form toggle
document.querySelectorAll('.reply-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const form = document.querySelector(`[data-reply-form="${btn.dataset.commentId}"]`);
        if (form) {
            form.classList.toggle('hidden');
        }
    });
});

document.querySelectorAll('.cancel-reply-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        btn.closest('.reply-form').classList.add('hidden');
    });
});

function nl2br(str) {
    return str.replace(/\n/g, '<br>');
}
</script>
@endonce
@endpush