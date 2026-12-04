<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One token in one proposal's title.
 *
 * There is no primary key column — the composite (proposal_id, token) is the
 * key, which is what makes the similarity join a set operation rather than a
 * row-by-row comparison.
 *
 * This model is read-heavy and written in bulk. It deliberately has no
 * timestamps: a token index row has no meaningful lifecycle of its own.
 */
class ProposalToken extends Model
{
    protected $table = 'proposal_tokens';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'proposal_id',
        'token',
        'tf',
    ];

    protected function casts(): array
    {
        return [
            'tf' => 'integer',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }
}
