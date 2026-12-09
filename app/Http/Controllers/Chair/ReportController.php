<?php

namespace App\Http\Controllers\Chair;

use App\Enums\ProposalStatus;
use App\Enums\SimilarityAlgorithm;
use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\Proposal;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Chair-only reports: CSV and PDF.
 *
 * The three downloads read their rows through the `mysql_report` connection,
 * which is granted SELECT on the reporting views only. Term lookups (needed
 * for the label and filename) still use the application connection; the
 * report data itself never touches a base table under that account.
 *
 * The views already compute the joins, so the screen, the CSV and the PDF see
 * the same rows. The only thing done here is turning raw status/algorithm
 * values into their human labels and applying the configured thresholds.
 */
class ReportController extends Controller
{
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

        // The view has one row per active adviser and already computes the
        // utilisation that the dashboard shows.
        $load = $this->reports()
            ->table('v_adviser_load')
            ->orderByDesc('utilisation_pct')
            ->get();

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

        $proposals = $this->reports()
            ->table('v_report_proposal_summary')
            ->when($term !== null, fn ($q) => $q->where('term_id', $term->id))
            ->orderByRaw("FIELD(status, 'submitted', 'under_review', 'revision', 'draft', 'approved', 'rejected')")
            ->orderByDesc('submitted_at')
            ->get()
            ->map(fn ($row) => $this->presentProposal($row));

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

        $matches = $this->reports()
            ->table('v_report_similarity')
            ->when($term !== null, fn ($q) => $q->where('term_id', $term->id))
            ->where('score', '>=', 0.30)
            ->orderByDesc('score')
            ->get()
            ->map(fn ($row) => $this->presentMatch($row));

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
                    $p->group_code,
                    $p->program_code,
                    $p->specialization_name,
                    $p->status_label,
                    $p->version,
                    $p->similarity_score !== null ? number_format($p->similarity_score * 100, 1).'%' : '—',
                    $p->submitted_date ?? '—',
                    $p->decided_date ?? '—',
                    $p->decided_by_name ?? '—',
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
                    $m->proposal_title,
                    $m->proposal_group_code,
                    $m->matched_title,
                    $m->matched_group_code,
                    $m->algorithm_label,
                    number_format($m->score * 100, 1).'%',
                    $m->blocking ? 'Yes' : 'No',
                    $m->warning ? 'Yes' : 'No',
                    $m->computed_at ?? '—',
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

    /**
     * The reporting connection is deliberately separate from the application
     * connection. It can read the reporting views and nothing else, so a
     * mistake in a report can never expose users, sessions or audit rows.
     */
    private function reports(): ConnectionInterface
    {
        // Tests and minimal environments may not define a report account.
        // Only then does the export fall back to the default connection;
        // production sets DB_REPORT_USERNAME and stays view-only.
        if (blank(config('database.connections.mysql_report.username'))) {
            return DB::connection();
        }

        return DB::connection('mysql_report');
    }

    /**
     * Shape a proposal view row for the CSV and PDF templates.
     *
     * Enums stay in PHP; the view returns the raw status so the label and
     * badge tone are defined exactly once (ProposalStatus).
     */
    private function presentProposal(object $row): object
    {
        $status = ProposalStatus::from($row->status);

        return (object) [
            'title' => $row->title,
            'group_code' => $row->group_code,
            'program_code' => $row->program_code,
            'specialization_name' => $row->specialization_name,
            'status_label' => $status->label(),
            'status_tone' => $status->tone(),
            'version' => (int) $row->version,
            'similarity_score' => $row->similarity_score !== null ? (float) $row->similarity_score : null,
            'submitted_date' => $row->submitted_at ? Carbon::parse($row->submitted_at)->format('Y-m-d') : null,
            'decided_date' => $row->decided_at ? Carbon::parse($row->decided_at)->format('Y-m-d') : null,
            'decided_by_name' => $row->decided_by_name,
            'decision_notes' => $row->decision_notes,
        ];
    }

    /**
     * Shape a similarity view row. The blocking/warning verdict is the same
     * config-driven policy the rest of the application uses, so the report
     * cannot disagree with the chair screen.
     */
    private function presentMatch(object $row): object
    {
        $score = (float) $row->score;

        return (object) [
            'proposal_title' => $row->proposal_title,
            'proposal_group_code' => $row->proposal_group_code,
            'matched_title' => $row->matched_title,
            'matched_group_code' => $row->matched_group_code,
            'algorithm_label' => SimilarityAlgorithm::from($row->algorithm)->label(),
            'score' => $score,
            'blocking' => $score >= (float) config('thesishub.block_threshold'),
            'warning' => $score >= (float) config('thesishub.warn_threshold'),
            'computed_at' => $row->computed_at ? Carbon::parse($row->computed_at)->format('Y-m-d H:i:s') : null,
        ];
    }
}
