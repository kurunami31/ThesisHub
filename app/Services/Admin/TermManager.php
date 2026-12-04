<?php

namespace App\Services\Admin;

use App\Models\AcademicTerm;
use App\Models\Proposal;
use Illuminate\Support\Facades\DB;

/**
 * Term lifecycle operations.
 *
 * Only one term may be active at a time (enforced by a generated-column
 * unique index). Activating a term is a transaction that deactivates all
 * others first.
 */
class TermManager
{
    public function create(array $data): AcademicTerm
    {
        return AcademicTerm::create($data);
    }

    public function activate(AcademicTerm $term): void
    {
        DB::transaction(function () use ($term) {
            // Block if there are open proposals in other terms that would be stranded
            $openInOtherTerms = Proposal::query()
                ->whereHas('group', function ($query) use ($term) {
                    $query->where('academic_term_id', '!=', $term->id);
                })
                ->whereIn('status', ['submitted', 'under_review', 'revision'])
                ->exists();

            if ($openInOtherTerms) {
                throw new \RuntimeException('Cannot activate this term while proposals in other terms are still under review.');
            }

            // Deactivate all, then activate this one
            AcademicTerm::where('is_active', true)->update(['is_active' => false]);
            $term->update(['is_active' => true]);
        });
    }
}
