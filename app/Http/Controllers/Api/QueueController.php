<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Repositories\Contracts\AdviserRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Lightweight poll endpoint for the chair's review queue.
 *
 * Returns only the counts and the oldest few items so the UI can decide
 * whether to refresh. No external service, no WebSocket — a 15-second
 * poll is plenty for a department-scale queue.
 */
class QueueController extends Controller
{
    public function __construct(
        private readonly AdviserRepositoryInterface $advisers,
    ) {}

    public function status(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Proposal::class);

        $termId = $request->integer('term_id');

        $pending = Proposal::query()
            ->whereIn('status', ['submitted', 'under_review'])
            ->when($termId !== null, fn ($q) => $q->forTerm($termId))
            ->count();

        $oldest = Proposal::query()
            ->with(['group.leader.user', 'group.program', 'specialization'])
            ->whereIn('status', ['submitted', 'under_review'])
            ->when($termId !== null, fn ($q) => $q->forTerm($termId))
            ->orderBy('submitted_at')
            ->limit(5)
            ->get([
                'id',
                'title',
                'status',
                'version',
                'submitted_at',
                'group_id',
                'specialization_id',
            ]);

        $load = $this->advisers->loadBoard();

        return response()->json([
            'pending' => $pending,
            'oldest' => $oldest->map(fn ($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'status' => $p->status->value,
                'version' => $p->version,
                'submitted_at' => $p->submitted_at?->toISOString(),
                'group' => $p->group?->code,
                'program' => $p->group?->program?->code,
                'specialization' => $p->specialization?->name,
                'waiting_minutes' => $p->submitted_at
                    ? (int) $p->submitted_at->diffInMinutes(now())
                    : null,
            ])->values(),
            'adviser_load' => $load->map(fn ($row) => [
                'faculty_profile_id' => (int) $row->faculty_profile_id,
                'adviser_name' => $row->adviser_name,
                'active_groups' => (int) $row->active_groups,
                'max_advisees' => (int) $row->max_advisees,
                'slots_remaining' => (int) $row->slots_remaining,
                'utilisation_pct' => min(100, (float) $row->utilisation_pct),
            ])->values(),
            'fetched_at' => now()->toISOString(),
        ]);
    }
}
