@php
    $comments = $proposal->comments()->visibleTo(auth()->user())->get();
@endphp

@if ($comments->isNotEmpty())
    <div class="comments-list">
        @foreach ($comments as $comment)
            @include('partials._comment', ['comment' => $comment, 'depth' => 0])
        @endforeach
    </div>
@else
    <p class="text-muted" style="text-align: center; padding: 20px 0;">No comments yet.</p>
@endif

@if (auth()->user()->can('comment', $proposal))
    <form method="POST" action="{{ route('student.proposal.comments.store', $proposal) }}" class="comment-form" data-comment-form>
        @csrf
        <textarea name="body" class="textarea" rows="3" placeholder="Write a comment..." aria-label="Write a comment" required></textarea>
        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Post comment</button>
        </div>
    </form>
@endif