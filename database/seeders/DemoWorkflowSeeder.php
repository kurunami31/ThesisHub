<?php

namespace Database\Seeders;

use App\Support\TextNormalizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The live term: twenty groups, one per realistic situation.
 *
 * Six named scenarios cover every proposal state so the demo never starts on
 * an empty screen. Fourteen further groups give the chair's load board a
 * believable spread — and two of them are deliberately assigned to advisers
 * whose specializations do not match, so the "mismatched assignments" report
 * has something to find.
 *
 * One adviser (Dr. Villaflor, capacity 3) is seeded to exactly full. That is
 * not an accident: it is the target for the capacity check, the 409 response,
 * and the rollback demonstration.
 */
class DemoWorkflowSeeder extends Seeder
{
    private TextNormalizer $normalizer;

    private int $termId;

    private $programIds;

    private $specializationIds;

    private array $advisers = [];

    private array $students = [];

    private ?int $chairId = null;

    /** Deterministic ordering so screenshots and docs stay reproducible. */
    private int $sequence = 0;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Refusing to seed demo workflow data while APP_ENV=production.');

            return;
        }

        if (DB::table('capstone_groups')->where('code', 'like', '%-G%')->exists()) {
            $this->command?->warn('Demo workflow already seeded — skipping.');

            return;
        }

        $this->normalizer = new TextNormalizer(config('thesishub.stopwords'));
        $this->termId = (int) DB::table('academic_terms')->where('is_active', true)->value('id');
        $this->programIds = DB::table('programs')->pluck('id', 'code');
        $this->specializationIds = DB::table('specializations')->pluck('id', 'name');
        // Only people who actually hold the adviser job. Before Phase 1 this
        // was every faculty profile; now a coordinator, panel member or
        // administrative employee has a profile too, and assigning groups by
        // profile position would quietly put twenty groups on the wrong desk.
        // Employee number keeps the demo's original ordering (EMP-1001…1008)
        // regardless of the order the user seeder ran in.
        $this->advisers = DB::table('faculty_profiles')
            ->join('faculty_roles', 'faculty_roles.faculty_profile_id', '=', 'faculty_profiles.id')
            ->where('faculty_roles.role', 'adviser')
            ->whereNull('faculty_roles.revoked_at')
            ->orderBy('faculty_profiles.employee_number')
            ->pluck('faculty_profiles.id')
            ->all();
        $this->students = DB::table('student_profiles')->orderBy('id')->pluck('id')->all();
        $this->chairId = DB::table('users')->where('role', 'chair')->value('id');

        // The six scenarios, in proposal-state order. The `adviser` value is a
        // position in $advisers, not a database id: ids shift when the seeder
        // is run inside a rolled-back test transaction (or into a database
        // that already has rows), so resolving by position keeps the demo
        // reproducible everywhere.
        $scenarios = [
            [
                'code' => 'BSIT-G1', 'group_status' => 'forming', 'proposal_status' => 'draft',
                'title' => 'Campus Lost and Found Reporting with Photo Verification',
                'adviser' => null, 'student' => 150,
            ],
            [
                'code' => 'BSIT-G2', 'group_status' => 'forming', 'proposal_status' => 'draft',
                // Deliberately 0.83 similar to an archived title. It is a
                // draft on purpose: the demo is the student pressing Submit
                // and being refused, which cannot be shown if it is already
                // submitted.
                'title' => 'Barangay Resident Profiling and Certificate Issuance Portal',
                'adviser' => null, 'student' => 151,
            ],
            [
                'code' => 'BSCS-G1', 'group_status' => 'forming', 'proposal_status' => 'submitted',
                'title' => 'Laboratory Equipment Borrowing Log with Barcode Scanning',
                'adviser' => null, 'student' => 152,
            ],
            [
                'code' => 'BSCS-G2', 'group_status' => 'active', 'proposal_status' => 'under_review',
                'title' => 'Sensor-Based Water Tank Level Monitoring for Dormitories',
                'adviser' => 5, 'student' => 153,
            ],
            [
                'code' => 'BSIS-G1', 'group_status' => 'active', 'proposal_status' => 'approved',
                'title' => 'Clinic Medicine Stock and Expiry Watchlist',
                'adviser' => 2, 'student' => 154,
            ],
            [
                'code' => 'BSIS-G2', 'group_status' => 'forming', 'proposal_status' => 'revision',
                'title' => 'Faculty Consultation Hour Booking and No-Show Tracking',
                'adviser' => 6, 'student' => 155,
            ],
        ];

        foreach ($scenarios as $scenario) {
            $this->createGroup($scenario);
        }

        // Fourteen further live groups. Adviser indexes are chosen so that
        // Villaflor (index 0, capacity 3) ends exactly full, and so that two
        // groups sit with advisers outside their specialization.
        $fillers = [
            ['BSIT-G3', 'Campus Shuttle Route and Schedule Information Board',              0, 'approved'],
            ['BSIT-G4', 'Laboratory Network Outage Reporting and Resolution Log',           0, 'under_review'],
            ['BSIT-G5', 'RFID-Based Equipment Custody Tracking',                            0, 'under_review'],
            ['BSCS-G3', 'Student Research Topic Recommender Using Past Titles',             1, 'approved'],
            ['BSCS-G4', 'Enrollment Dropout Risk Dashboard for the Registrar',              1, 'under_review'],
            ['BSCS-G5', 'Canteen Sales Forecasting for Stock Planning',                     1, 'approved'],
            ['BSIT-G6', 'Barangay Household Data Entry Portal with Offline Mode',           2, 'under_review'],
            ['BSIT-G7', 'Faculty Consultation Booking Calendar',                            2, 'approved'],
            ['BSIT-G8', 'Campus Event Ticketing with QR Validation',                        2, 'under_review'],
            ['BSIS-G3', 'Alumni Records Verification Workflow',                             3, 'approved'],
            ['BSIS-G4', 'Document Request Queue with SMS Status Updates',                   3, 'under_review'],
            // Deliberate mismatch: an information-management topic with an
            // adviser whose specializations are Web and Networks.
            ['BSIS-G5', 'Scholarship Document Checklist Tracker',                           4, 'under_review'],
            // Deliberate mismatch: an information-management topic with an
            // adviser whose specializations are Data Science and Web.
            ['BSIS-G6', 'Sports Equipment Loan Ledger',                                     5, 'approved'],
            ['BSIS-G7', 'Org Membership Dues and Receipt Ledger',                           6, 'under_review'],
        ];

        foreach ($fillers as $index => [$code, $title, $adviserIndex, $status]) {
            $this->createGroup([
                'code' => $code,
                'group_status' => 'active',
                'proposal_status' => $status,
                'title' => $title,
                'adviser' => $adviserIndex,
                // Students 0-13 already led archived groups in earlier terms.
                // The unique key is (term, leader), so reusing them in the
                // live term is correct, not a violation.
                'student' => $index,
            ]);
        }
    }

    /**
     * @param  array{code: string, group_status: string, proposal_status: string, title: string, adviser: int|null, student: int}  $data
     */
    private function createGroup(array $data): void
    {
        $now = Carbon::now();
        $programCode = substr($data['code'], 0, 4);
        $adviserId = $data['adviser'] === null ? null : $this->advisers[$data['adviser']];

        $this->sequence++;
        $daysAgo = 2 + ($this->sequence % 9);

        $groupId = DB::table('capstone_groups')->insertGetId([
            'academic_term_id' => $this->termId,
            'program_id' => $this->programIds[$programCode],
            'leader_student_id' => $this->students[$data['student']],
            'adviser_id' => $adviserId,
            'code' => $data['code'],
            'status' => $data['group_status'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('group_members')->insert([
            'group_id' => $groupId,
            'student_profile_id' => $this->students[$data['student']],
            'role_in_group' => 'leader',
            'joined_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $status = $data['proposal_status'];
        $isSubmitted = in_array($status, ['submitted', 'under_review', 'approved', 'revision'], true);
        $isDecided = in_array($status, ['approved', 'rejected'], true);

        $proposalId = DB::table('proposals')->insertGetId([
            'group_id' => $groupId,
            'specialization_id' => $this->specializationIds[$this->trackFor($data['title'])] ?? null,
            'title' => $data['title'],
            // Keep this comfortably above the 150-character minimum the
            // proposal form enforces, so the seeded drafts show a ready-to-
            // submit state instead of tripping their own validation.
            'abstract' => "This study proposes {$data['title']} to replace the manual process currently used by the partner office, reducing turnaround time and keeping records accurate.",
            'normalized_title' => $this->normalizer->normalize($data['title']),
            'status' => $status,
            'version' => 1,
            'parent_id' => null,
            'submitted_at' => $isSubmitted ? $now->copy()->subDays($daysAgo) : null,
            'decided_at' => $isDecided ? $now->copy()->subDay() : null,
            'decided_by' => $isDecided ? $this->chairId : null,
            'decision_notes' => $status === 'revision'
                ? 'Narrow the scope to one college and add a measurable success metric.'
                : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->storeTokens($proposalId, $this->normalizer->tokenize($data['title']));

        if ($adviserId !== null) {
            DB::table('adviser_assignments')->insert([
                'group_id' => $groupId,
                'faculty_profile_id' => $adviserId,
                'assigned_by' => $this->chairId,
                'assigned_at' => $now->copy()->subDays(10),
                'ended_at' => null,
                'reason' => 'Initial assignment.',
                'is_override' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->scoreAgainstArchive($proposalId);
    }

    /**
     * Assign a track from the title.
     *
     * The order matters: an RFID inventory topic is a networks project before
     * it is an inventory one, and "equipment" alone must not pull it into
     * Information Management.
     */
    private function trackFor(string $title): string
    {
        $t = mb_strtolower($title);

        return match (true) {
            str_contains($t, 'network'),
            str_contains($t, 'outage'),
            str_contains($t, 'rfid'),
            str_contains($t, 'sensor'),
            str_contains($t, 'water tank'),
            str_contains($t, 'cyber') => 'Networks & Cybersecurity',

            str_contains($t, 'forecast'),
            str_contains($t, 'recommender'),
            str_contains($t, 'dropout'),
            str_contains($t, 'risk dashboard') => 'Data Science & Analytics',

            str_contains($t, 'records'),
            str_contains($t, 'document'),
            str_contains($t, 'scholarship'),
            str_contains($t, 'stock'),
            str_contains($t, 'inventory'),
            str_contains($t, 'loan'),
            str_contains($t, 'ledger'),
            str_contains($t, 'booking'),
            str_contains($t, 'consultation'),
            str_contains($t, 'membership'),
            str_contains($t, 'dues'),
            str_contains($t, 'equipment') => 'Information Management',

            default => 'Web & Mobile Systems',
        };
    }

    /**
     * @param  array<string, int>  $tokens
     */
    private function storeTokens(int $proposalId, array $tokens): void
    {
        if ($tokens === []) {
            return;
        }

        $rows = [];

        foreach ($tokens as $token => $tf) {
            $rows[] = ['proposal_id' => $proposalId, 'token' => $token, 'tf' => $tf];
        }

        DB::table('proposal_tokens')->insert($rows);
    }

    /**
     * Score one new proposal against everything already stored, and keep the
     * matches at or above the reporting floor.
     */
    private function scoreAgainstArchive(int $proposalId): void
    {
        $mine = DB::table('proposal_tokens')
            ->where('proposal_id', $proposalId)
            ->pluck('token')
            ->all();

        if ($mine === []) {
            return;
        }

        $others = DB::table('proposal_tokens')
            ->where('proposal_id', '<>', $proposalId)
            ->get(['proposal_id', 'token'])
            ->groupBy('proposal_id');

        $rows = [];
        $best = 0.0;

        foreach ($others as $otherId => $records) {
            $theirs = $records->pluck('token')->all();
            $intersection = count(array_intersect($mine, $theirs));
            $union = count($mine) + count($theirs) - $intersection;

            if ($union === 0) {
                continue;
            }

            $score = round($intersection / $union, 4);

            if ($score < 0.30) {
                continue;
            }

            $best = max($best, $score);

            $rows[] = [
                'proposal_id' => $proposalId,
                'matched_proposal_id' => $otherId,
                'algorithm' => 'jaccard',
                'score' => $score,
                'computed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($rows !== []) {
            DB::table('similarity_matches')->insert($rows);
            DB::table('proposals')->where('id', $proposalId)->update(['similarity_score' => $best]);
        }
    }
}
