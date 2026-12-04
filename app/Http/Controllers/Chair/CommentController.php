<?php

namespace App\Http\Controllers\Chair;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chair\StoreCommentRequest;
use App\Models\Proposal;
use App\Models\ProposalComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Proposal $proposal): RedirectResponse
    {
        $user = $request->user();
        $isPrivate = $request->boolean('is_private');

        // Only chair and admin can post private comments
        if ($isPrivate && ! ($user->isChair() || $user->isAdmin())) {
            $isPrivate = false;
        }

        $comment = $proposal->comments()->create([
            'user_id' => $user->id,
            'body' => $request->validated()['body'],
            'is_private' => $isPrivate,
        ]);

        return back()->with('flash', [
            'type' => 'success',
            'message' => $isPrivate ? 'Private note posted.' : 'Comment posted.',
        ]);
    }

    public function update(Request $request, ProposalComment $comment): RedirectResponse
    {
        $this->authorize('update', $comment);

        $comment->update([
            'body' => $request->validate(['body' => 'required|string|max:5000'])['body'],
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
