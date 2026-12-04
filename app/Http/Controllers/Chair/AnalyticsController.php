<?php

namespace App\Http\Controllers\Chair;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $termId = $request->integer('term_id');
        $term = $termId ? AcademicTerm::find($termId) : null;
        $term ??= AcademicTerm::active()->first();

        // Funnel data: v_term_funnel aggregates by term + program, so sum
        // across programs to get the department-wide picture for one term.
        $funnel = DB::table('v_term_funnel')
            ->when($term, fn ($query) => $query->where('term_id', $term->id))
            ->selectRaw('
                COALESCE(SUM(total_proposals), 0) AS total_proposals,
                COALESCE(SUM(submitted), 0) AS submitted,
                COALESCE(SUM(under_review), 0) AS under_review,
                COALESCE(SUM(approved), 0) AS approved,
                COALESCE(SUM(rejected), 0) AS rejected,
                COALESCE(SUM(revision), 0) AS revision
            ')
            ->first();

        $funnelData = [
            'submitted' => (int) ($funnel->submitted ?? 0),
            'under_review' => (int) ($funnel->under_review ?? 0),
            'approved' => (int) ($funnel->approved ?? 0),
            'rejected' => (int) ($funnel->rejected ?? 0),
            'revision' => (int) ($funnel->revision ?? 0),
        ];

        // Median days to decision. MySQL 8 has no PERCENTILE_CONT, so pick
        // the middle row(s) with ROW_NUMBER/COUNT window functions.
        $medianDays = DB::query()
            ->fromSub(
                DB::table('v_proposal_decision_times as pdt')
                    ->join('capstone_groups as cg', 'cg.id', '=', 'pdt.group_id')
                    ->when($term, fn ($query) => $query->where('cg.academic_term_id', $term->id))
                    ->whereNotNull('pdt.days_to_decision')
                    ->selectRaw('
                        pdt.days_to_decision,
                        ROW_NUMBER() OVER (ORDER BY pdt.days_to_decision) AS rn,
                        COUNT(*) OVER () AS cnt
                    '),
                'ordered_decisions'
            )
            ->whereRaw('rn IN (FLOOR((cnt + 1) / 2), CEIL((cnt + 1) / 2))')
            ->avg('days_to_decision');

        // Similarity distribution
        $similarityDist = DB::table('v_similarity_distribution')
            ->pluck('count', 'verdict');

        // Adviser workload
        $adviserLoad = DB::table('v_adviser_workload')
            ->get();

        return view('chair.analytics.index', [
            'term' => $term,
            'terms' => AcademicTerm::orderByDesc('school_year')->orderByDesc('semester')->get(),
            'funnelData' => $funnelData,
            'medianDays' => $medianDays,
            'similarityDist' => $similarityDist,
            'adviserLoad' => $adviserLoad,
        ]);
    }
}
