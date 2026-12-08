<?php

namespace Database\Seeders;

use App\Support\TextNormalizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Imports the historical title archive.
 *
 * Every archived title becomes a completed group with an approved proposal,
 * spread across the seven past terms. The titles themselves live in
 * database/seeders/data/seed_titles.php and are clearly marked as sample data.
 *
 * After inserting, this seeder runs the same Jaccard comparison the application
 * runs, so the duplicate report has real collisions to show on first boot
 * instead of an empty screen.
 */
class ArchiveSeeder extends Seeder
{
    private TextNormalizer $normalizer;

    /** @var array<int, array<int, string>> proposal id => tokens */
    private array $tokenSets = [];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Refusing to seed demo archive data while APP_ENV=production.');

            return;
        }

        // Never double-import. If any proposal exists, the archive is there.
        if (DB::table('proposals')->exists()) {
            $this->command?->warn('Archive already seeded — skipping.');

            return;
        }

        $this->normalizer = new TextNormalizer(config('thesishub.stopwords'));

        $archiveTerms = DB::table('academic_terms')
            ->where('is_active', false)
            ->orderBy('starts_on')
            ->get();

        $programIds = DB::table('programs')->pluck('id', 'code');
        $specializationIds = DB::table('specializations')->pluck('id', 'name');
        $students = DB::table('student_profiles')->orderBy('id')->pluck('id')->all();
        $advisers = DB::table('faculty_profiles')->orderBy('id')->pluck('id')->all();
        $chairId = DB::table('users')->where('role', 'chair')->value('id');

        $entries = $this->flattenTitles();

        $programCodes = ['BSIT', 'BSCS', 'BSIS'];

        foreach ($entries as $index => $entry) {
            $term = $archiveTerms[$index % $archiveTerms->count()];

            $programCode = $programCodes[$index % count($programCodes)];
            $leaderId = $students[$index % count($students)];
            $adviserId = $advisers[$index % count($advisers)];

            $starts = Carbon::parse($term->starts_on);

            $groupId = DB::table('capstone_groups')->insertGetId([
                'academic_term_id' => $term->id,
                'program_id' => $programIds[$programCode],
                'leader_student_id' => $leaderId,
                'adviser_id' => $adviserId,
                'code' => sprintf('%s-%d-%03d', $programCode, $term->id, $index + 1),
                'status' => 'completed',
                'created_at' => $starts,
                'updated_at' => $starts,
            ]);

            $tokens = $this->normalizer->tokenize($entry['title']);

            $submittedAt = $starts->copy()->addDays(30);
            $decidedAt = $starts->copy()->addDays(52);

            $proposalId = DB::table('proposals')->insertGetId([
                'group_id' => $groupId,
                'specialization_id' => $specializationIds[$entry['specialization']] ?? null,
                'title' => $entry['title'],
                'abstract' => $this->buildAbstract($entry['title'], $entry['specialization']),
                'normalized_title' => $this->normalizer->normalize($entry['title']),
                'status' => 'approved',
                'version' => 1,
                'parent_id' => null,
                'similarity_score' => null,
                'submitted_at' => $submittedAt,
                'decided_at' => $decidedAt,
                'decided_by' => $chairId,
                'decision_notes' => 'Archived title imported from the department record.',
                'created_at' => $submittedAt,
                'updated_at' => $decidedAt,
            ]);

            $this->storeTokens($proposalId, $tokens);
            $this->tokenSets[$proposalId] = array_keys($tokens);
        }

        $this->computeArchiveMatches();
    }

    /**
     * @return array<int, array{title: string, specialization: string}>
     */
    private function flattenTitles(): array
    {
        /** @var array<string, array<int, string>> $grouped */
        $grouped = require database_path('seeders/data/seed_titles.php');

        $entries = [];

        foreach ($grouped as $specialization => $titles) {
            foreach ($titles as $title) {
                $entries[] = [
                    'title' => $title,
                    'specialization' => $specialization,
                ];
            }
        }

        return $entries;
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
            $rows[] = [
                'proposal_id' => $proposalId,
                'token' => $token,
                'tf' => $tf,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('proposal_tokens')->insert($chunk);
        }
    }

    /**
     * Pairwise Jaccard over the whole archive, stored where the score is high
     * enough to be interesting. 150 titles is ~11,000 comparisons — fast
     * enough to do synchronously at seed time.
     */
    private function computeArchiveMatches(): void
    {
        $ids = array_keys($this->tokenSets);
        $rows = [];
        $best = [];

        foreach ($ids as $i => $a) {
            foreach ($ids as $j => $b) {
                if ($j <= $i) {
                    continue;
                }

                $score = $this->jaccard($this->tokenSets[$a], $this->tokenSets[$b]);

                if ($score < 0.30) {
                    continue;
                }

                $rows[] = [
                    'proposal_id' => $a,
                    'matched_proposal_id' => $b,
                    'algorithm' => 'jaccard',
                    'score' => $score,
                    'computed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $best[$a] = max($best[$a] ?? 0, $score);
                $best[$b] = max($best[$b] ?? 0, $score);
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('similarity_matches')->insert($chunk);
        }

        foreach ($best as $proposalId => $score) {
            DB::table('proposals')->where('id', $proposalId)->update([
                'similarity_score' => round($score, 4),
            ]);
        }
    }

    /**
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     */
    private function jaccard(array $a, array $b): float
    {
        $intersection = count(array_intersect($a, $b));
        $union = count($a) + count($b) - $intersection;

        return $union > 0 ? round($intersection / $union, 4) : 0.0;
    }

    private function buildAbstract(string $title, string $specialization): string
    {
        return "This capstone project developed {$title}. "
            ."It falls under the {$specialization} track and was undertaken to address a "
            .'documented operational gap in the partner organization. The study covers the '
            .'design, implementation, and evaluation of the system.';
    }
}
