<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttachmentRequest;
use App\Models\Proposal;
use App\Models\ProposalAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttachmentController extends Controller
{
    /**
     * Allowed MIME types for proposal attachments.
     */
    private const ALLOWED_MIMES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    private const MAX_SIZE = 10 * 1024 * 1024; // 10 MB

    public function store(StoreAttachmentRequest $request, Proposal $proposal): RedirectResponse
    {
        $this->authorize('attach', $proposal);

        $file = $request->file('file');

        // MIME sniff to prevent extension spoofing
        $mime = finfo_file(finfo_open(FILEINFO_MIME_TYPE), $file->getRealPath());
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            return back()->withErrors(['file' => 'File type not allowed. Use PDF, DOC, or DOCX.']);
        }

        if ($file->getSize() > self::MAX_SIZE) {
            return back()->withErrors(['file' => 'File exceeds 10 MB limit.']);
        }

        // Compute SHA-256
        $contents = file_get_contents($file->getRealPath());
        $checksum = hash('sha256', $contents);

        // Determine next version number
        $nextVersion = ($proposal->attachments()->max('version') ?? 0) + 1;

        // Store on private disk
        $extension = $file->getClientOriginalExtension();
        $safeName = "v{$nextVersion}-".now()->format('YmdHis').".{$extension}";
        $path = "proposals/{$proposal->id}/{$safeName}";

        Storage::disk('private')->put($path, $contents);

        // Create record
        ProposalAttachment::create([
            'proposal_id' => $proposal->id,
            'uploaded_by' => Auth::id(),
            'version' => $nextVersion,
            'original_name' => $file->getClientOriginalName(),
            'disk' => 'private',
            'path' => $path,
            'mime_type' => $mime,
            'size_bytes' => $file->getSize(),
            'checksum_sha256' => $checksum,
        ]);

        return back()->with('flash', ['type' => 'success', 'message' => 'Attachment uploaded.']);
    }

    public function download(ProposalAttachment $attachment): BinaryFileResponse
    {
        $this->authorize('downloadAttachment', $attachment->proposal);

        if (! $attachment->verifyChecksum()) {
            abort(500, 'File integrity check failed.');
        }

        return Storage::disk($attachment->disk)
            ->download($attachment->path, $attachment->original_name);
    }

    public function destroy(Request $request, ProposalAttachment $attachment): RedirectResponse
    {
        $this->authorize('deleteAttachment', $attachment->proposal);

        // Delete file from storage
        if (Storage::disk($attachment->disk)->exists($attachment->path)) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        }

        $attachment->delete();

        return back()->with('flash', ['type' => 'success', 'message' => 'Attachment deleted.']);
    }
}
