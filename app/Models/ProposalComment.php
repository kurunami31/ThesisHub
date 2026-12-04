<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A comment on a proposal. Supports one level of threading via parent_id.
 *
 * is_private = true means only staff (adviser, chair, admin) can see it.
 * Students never see private comments.
 */
class ProposalComment extends Model
{
    use HasFactory;

    protected $fillable = [
        'proposal_id',
        'user_id',
        'parent_id',
        'body',
        'is_private',
        'edited_at',
    ];

    protected function casts(): array
    {
        return [
            'is_private' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ProposalComment::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ProposalComment::class, 'parent_id')
            ->with('user')
            ->orderBy('created_at');
    }

    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeVisibleTo($query, User $user): void
    {
        if ($user->isStudent()) {
            $query->where('is_private', false);
        }
        // Adviser, chair, admin see everything
    }

    public function isEditableBy(User $user): bool
    {
        if ($this->user_id !== $user->id) {
            return false;
        }

        // Can edit while proposal is not final
        return ! $this->proposal->status->isFinal();
    }

    public function markEdited(): void
    {
        $this->update(['edited_at' => now()]);
    }
}
