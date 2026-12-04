<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreCommentRequest;
use App\Http\Requests\Student\UpdateCommentRequest;
use App\Models\Proposal;
use App\Models\ProposalComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Proposal $proposal): RedirectResponse
    {
        $this->authorize('comment', $proposal);

        $comment = $proposal->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated()['body'],
            'is_private' => false,
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Comment posted.']);
    }

    public function update(UpdateCommentRequest $request, ProposalComment $comment): RedirectResponse
    {
        $this->authorize('update', $comment);

        $comment->update([
            'body' => $request->validated()['body'],
            'edited_at' => now(),
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Comment updated.']);
    }

    public function destroy(Request $request, ProposalComment $comment): RedirectResponse
    {
        $this->authorize('delete', $comment);

        $comment->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'Comment deleted.']);
    }
}
