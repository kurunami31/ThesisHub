<?php

namespace App\Services\Proposals;

use App\Models\CapstoneGroup;
use App\Models\Proposal;
use App\Repositories\Contracts\ProposalRepositoryInterface;
use App\Support\TextNormalizer;

/**
 * Creates and edits proposal drafts.
 *
 * The reason this is a service rather than three lines in a controller: every
 * write must keep three things consistent — the raw title, the normalized
 * title, and the token index. A draft saved without tokens would silently
 * disappear from similarity checks, which is the worst kind of bug because the
 * screen still looks right.
 */
class ProposalDraftService
{
    public function __construct(
        private readonly ProposalRepositoryInterface $proposals,
        private readonly TextNormalizer $normalizer,
    ) {}

    /**
     * @param  array{title: string, abstract: string, specialization_id: int}  $data
     */
    public function create(CapstoneGroup $group, array $data): Proposal
    {
        $proposal = Proposal::create([
            'group_id' => $group->id,
            'specialization_id' => $data['specialization_id'],
            'title' => $data['title'],
            'abstract' => $data['abstract'],
            'normalized_title' => $this->normalizer->normalize($data['title']),
            'status' => 'draft',
            'version' => 1,
        ]);

        $this->proposals->replaceTokens($proposal->id, $this->normalizer->tokenize($data['title']));

        return $proposal;
    }

    /**
     * @param  array{title: string, abstract: string, specialization_id: int}  $data
     */
    public function update(Proposal $proposal, array $data): Proposal
    {
        $proposal->fill([
            'specialization_id' => $data['specialization_id'],
            'title' => $data['title'],
            'abstract' => $data['abstract'],
            'normalized_title' => $this->normalizer->normalize($data['title']),
        ]);

        $proposal->save();

        $this->proposals->replaceTokens($proposal->id, $this->normalizer->tokenize($data['title']));

        return $proposal;
    }
}
