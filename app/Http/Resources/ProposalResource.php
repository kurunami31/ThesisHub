<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API representation of a proposal.
 *
 * The resource is thin — it only shapes the response, it does not fetch
 * relations. The controller is responsible for loading what it needs.
 */
class ProposalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'group' => $this->whenLoaded('group', fn () => [
                'id' => $this->group->id,
                'code' => $this->group->code,
                'program' => $this->group->program?->code,
                'leader' => $this->group->leader?->user?->name,
                'adviser' => $this->group->adviser?->user?->name,
                'status' => $this->group->status->value,
            ]),
            'specialization' => $this->whenLoaded('specialization', fn () => [
                'id' => $this->specialization->id,
                'name' => $this->specialization->name,
            ]),
            'title' => $this->title,
            'abstract' => $this->abstract,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'version' => $this->version,
            'similarity_score' => $this->similarity_score,
            'submitted_at' => $this->submitted_at?->toISOString(),
            'decided_at' => $this->decided_at?->toISOString(),
            'decided_by' => $this->whenLoaded('decidedBy', fn () => [
                'id' => $this->decidedBy->id,
                'name' => $this->decidedBy->name,
            ]),
            'decision_notes' => $this->decision_notes,
            'matches' => $this->whenLoaded('matches', fn () => $this->matches->map(fn ($match) => [
                'algorithm' => $match->algorithm->value,
                'algorithm_label' => $match->algorithm->label(),
                'score' => $match->score,
                'is_blocking' => $match->isBlocking(),
                'is_warning' => $match->isWarning(),
                'matched_proposal' => $match->whenLoaded('matchedProposal', fn () => [
                    'id' => $match->matchedProposal->id,
                    'title' => $match->matchedProposal->title,
                    'status' => $match->matchedProposal->status->value,
                    'year' => $match->matchedProposal->created_at?->year,
                ]),
            ])->values()),
        ];
    }
}
