<?php

namespace App\Http\Controllers\Chair;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\Proposal;
use App\Models\SimilarityMatch;
use App\Repositories\Contracts\AdviserRepositoryInterface;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Chair-only reports: CSV and PDF.
 *
 * Every report reads from the same views that power the dashboard, so the
 * numbers on the screen and in the export can never disagree.
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly AdviserRepositoryInterface $advisers,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Proposal::class);

        return view('chair.reports.index', [
            'terms' => AcademicTerm::orderByDesc('starts_on')->get(),
            'currentTerm' => AcademicTerm::active()->first(),
        ]);
    }

    public function adviserLoad(Request $request)
    {
        Gate::authorize('viewAny', Proposal::class);

        $term = $request->filled('term_id')
            ? AcademicTerm::findOrFail($request->integer('term_id'))
            : AcademicTerm::active()->first();

        $load = $this->advisers->loadBoard();

        $format = $request->string('format')->toString() ?? 'csv';

        if ($format === 'pdf') {
            return $this->adviserLoadPdf($term, $load);
        }

        return $this->adviserLoadCsv($term, $load);
    }

    public function proposalSummary(Request $request)
    {
        Gate::authorize('viewAny', Proposal::class);

        $term = $request->filled('term_id')
            ? AcademicTerm::findOrFail($request->integer('term_id'))
            : AcademicTerm::active()->first();

        $proposals = Proposal::query()
            ->with(['group.leader.user', 'group.program', 'specialization', 'decidedBy'])
            ->when($term !== null, fn ($q) => $q->forTerm($term->id))
            ->orderByRaw("FIELD(status, 'submitted', 'under_review', 'revision', 'draft', 'approved', 'rejected')")
            ->orderByDesc('submitted_at')
            ->get();

        $format = $request->string('format')->toString() ?? 'csv';

        if ($format === 'pdf') {
            return $this->proposalSummaryPdf($term, $proposals);
        }

        return $this->proposalSummaryCsv($term, $proposals);
    }

    public function similarityReport(Request $request)
    {
        Gate::authorize('viewAny', Proposal::class);

        $term = $request->filled('term_id')
            ? AcademicTerm::findOrFail($request->integer('term_id'))
            : AcademicTerm::active()->first();

        $matches = SimilarityMatch::query()
            ->with(['proposal.group', 'matchedProposal.group'])
            ->whereHas('proposal.group', fn ($q) => $q->when($term !== null, fn ($qq) => $qq->where('academic_term_id', $term->id)))
            ->where('score', '>=', 0.30)
            ->orderByDesc('score')
            ->get();

        $format = $request->string('format')->toString() ?? 'csv';

        if ($format === 'pdf') {
            return $this->similarityReportPdf($term, $matches);
        }

        return $this->similarityReportCsv($term, $matches);
    }

    private function adviserLoadCsv($term, $load)
    {
        $filename = "adviser-load-{$term->school_year}-{$term->semester}.csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($load, $term) {
            $out = fopen('php://output', 'w');

            // BOM for Excel UTF-8
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($out, [
                'Term', $term->label(),
                'Generated', now()->format('Y-m-d H:i:s'),
            ]);
            fputcsv($out, []);
            fputcsv($out, [
                'Adviser', 'Department', 'Max Advisees', 'Active Groups',
                'Slots Remaining', 'Utilisation %', 'At Capacity',
            ]);

            foreach ($load as $row) {
                $pct = min(100, (float) $row->utilisation_pct);
                fputcsv($out, [
                    $row->adviser_name,
                    $row->department_code,
                    (int) $row->max_advisees,
                    (int) $row->active_groups,
                    (int) $row->slots_remaining,
                    number_format($pct, 1),
                    (int) $row->slots_remaining <= 0 ? 'Yes' : 'No',
                ]);
            }

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function adviserLoadPdf($term, $load)
    {
        $pdf = Pdf::loadView('chair.reports.adviser-load', [
            'term' => $term,
            'load' => $load,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("adviser-load-{$term->school_year}-{$term->semester}.pdf");
    }

    private function proposalSummaryCsv($term, $proposals)
    {
        $filename = "proposal-summary-{$term->school_year}-{$term->semester}.csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($proposals, $term) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($out, ['Term', $term->label(), 'Generated', now()->format('Y-m-d H:i:s')]);
            fputcsv($out, []);
            fputcsv($out, [
                'Title', 'Group', 'Program', 'Track', 'Status', 'Version',
                'Similarity Score', 'Submitted', 'Decided', 'Decided By', 'Notes',
            ]);

            foreach ($proposals as $p) {
                fputcsv($out, [
                    $p->title,
                    $p->group?->code,
                    $p->group?->program?->code,
                    $p->specialization?->name,
                    $p->status->label(),
                    $p->version,
                    $p->similarity_score !== null ? number_format($p->similarity_score * 100, 1).'%' : '—',
                    $p->submitted_at?->format('Y-m-d') ?? '—',
                    $p->decided_at?->format('Y-m-d') ?? '—',
                    $p->decidedBy?->name ?? '—',
                    $p->decision_notes ?? '',
                ]);
            }

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function proposalSummaryPdf($term, $proposals)
    {
        $pdf = Pdf::loadView('chair.reports.proposal-summary', [
            'term' => $term,
            'proposals' => $proposals,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("proposal-summary-{$term->school_year}-{$term->semester}.pdf");
    }

    private function similarityReportCsv($term, $matches)
    {
        $filename = "similarity-report-{$term->school_year}-{$term->semester}.csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($matches, $term) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($out, ['Term', $term->label(), 'Generated', now()->format('Y-m-d H:i:s')]);
            fputcsv($out, []);
            fputcsv($out, [
                'Proposal', 'Group', 'Matched Proposal', 'Matched Group',
                'Algorithm', 'Score', 'Blocking?', 'Warning?', 'Computed',
            ]);

            foreach ($matches as $m) {
                fputcsv($out, [
                    $m->proposal?->title ?? '—',
                    $m->proposal?->group?->code ?? '—',
                    $m->matchedProposal?->title ?? '—',
                    $m->matchedProposal?->group?->code ?? '—',
                    $m->algorithm->label(),
                    number_format($m->score * 100, 1).'%',
                    $m->isBlocking() ? 'Yes' : 'No',
                    $m->isWarning() ? 'Yes' : 'No',
                    $m->computed_at?->format('Y-m-d H:i:s') ?? '—',
                ]);
            }

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function similarityReportPdf($term, $matches)
    {
        $pdf = Pdf::loadView('chair.reports.similarity', [
            'term' => $term,
            'matches' => $matches,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("similarity-report-{$term->school_year}-{$term->semester}.pdf");
    }
}
