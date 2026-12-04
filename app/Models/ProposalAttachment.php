<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A versioned file attached to a proposal.
 *
 * Files live on a private disk (storage/app/private/proposals/{proposalId}/).
 * Version numbers are auto-incremented per proposal inside a transaction.
 * SHA-256 checksum is verified on download.
 */
class ProposalAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'proposal_id',
        'uploaded_by',
        'version',
        'original_name',
        'disk',
        'path',
        'mime_type',
        'size_bytes',
        'checksum_sha256',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'size_bytes' => 'integer',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Get the full filesystem path for this attachment.
     */
    public function getFullPath(): string
    {
        return Storage::disk($this->disk)->path($this->path);
    }

    /**
     * Generate a signed download URL (temporary, for authorized users only).
     */
    public function temporaryUrl(int $minutes = 5): string
    {
        return Storage::disk($this->disk)->temporaryUrl(
            $this->path,
            now()->addMinutes($minutes)
        );
    }

    /**
     * Verify the stored checksum matches the current file.
     */
    public function verifyChecksum(): bool
    {
        if (! Storage::disk($this->disk)->exists($this->path)) {
            return false;
        }

        $contents = Storage::disk($this->disk)->get($this->path);
        $computed = hash('sha256', $contents);

        return hash_equals($this->checksum_sha256, $computed);
    }
}
