@php
    $comments = $proposal->comments()->get();
@endphp

@if ($comments->isNotEmpty())
    <div class="comments-list">
        @foreach ($comments as $comment)
            @include('partials._comment', ['comment' => $comment, 'depth' => 0])
        @endforeach
    </div>
@else
    <p class="text-muted">No comments yet.</p>
@endif

@if (auth()->user()->can('comment', $proposal))
    <form method="POST" action="{{ route('chair.proposal.comments.store', $proposal) }}" class="comment-form" data-comment-form>
        @csrf
        <div class="form-check mb-2">
            <input type="checkbox" name="is_private" id="is_private" class="checkbox" value="1">
            <label for="is_private" class="form-check-label small">Private note (visible to chair, admin, and assigned adviser only)</label>
        </div>
        <textarea name="body" class="textarea" rows="3" placeholder="Write a comment or private note..." aria-label="Write a comment or private note" required></textarea>
        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Post comment</button>
        </div>
    </form>
@endif