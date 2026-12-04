<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Applies the hand-written database objects from database/sql/.
 *
 * Why the SQL lives in files instead of inline in this migration:
 *   - the instructor can open, read and run each object on its own
 *   - the migration and the printed script cannot drift apart, because there
 *     is only one copy of the SQL
 *   - each file holds exactly one statement, so PDO can execute it without
 *     the client-side DELIMITER trick that multi-statement trigger files need
 *
 * Order matters: functions before views (v_adviser_load calls
 * fn_utilisation_pct), and triggers last (they reference every table).
 *
 * Runs on the admin connection because the application user deliberately has
 * no CREATE ROUTINE or TRIGGER privilege.
 */
return new class extends Migration
{
    /** @var array<string, string> object name => drop statement */
    private array $views = [
        'v_adviser_load' => 'DROP VIEW IF EXISTS v_adviser_load',
        'v_proposal_review_queue' => 'DROP VIEW IF EXISTS v_proposal_review_queue',
        'v_title_duplicates' => 'DROP VIEW IF EXISTS v_title_duplicates',
        'v_term_funnel' => 'DROP VIEW IF EXISTS v_term_funnel',
        'v_eligible_advisers' => 'DROP VIEW IF EXISTS v_eligible_advisers',
    ];

    private array $functions = [
        'fn_utilisation_pct' => 'DROP FUNCTION IF EXISTS fn_utilisation_pct',
    ];

    private array $procedures = [
        'sp_find_similar_titles' => 'DROP PROCEDURE IF EXISTS sp_find_similar_titles',
        'sp_assign_adviser' => 'DROP PROCEDURE IF EXISTS sp_assign_adviser',
    ];

    private array $triggers = [
        'trg_assignments_capacity_guard' => 'DROP TRIGGER IF EXISTS trg_assignments_capacity_guard',
        'trg_proposals_status_guard' => 'DROP TRIGGER IF EXISTS trg_proposals_status_guard',
        'trg_groups_status_guard' => 'DROP TRIGGER IF EXISTS trg_groups_status_guard',
        'trg_matches_audit' => 'DROP TRIGGER IF EXISTS trg_matches_audit',
    ];

    public function up(): void
    {
        $db = DB::connection('mysql_admin');

        // migrate:fresh drops tables but leaves views, procedures and
        // functions behind. Without this, a second run fails with
        // "function already exists" even though the schema looks clean.
        $this->dropAll($db);

        $this->runDirectory($db, '01_routines');
        $this->runDirectory($db, '02_views');
        $this->runDirectory($db, '03_triggers');
    }

    public function down(): void
    {
        $this->dropAll(DB::connection('mysql_admin'));
    }

    private function dropAll($db): void
    {
        foreach ($this->triggers as $drop) {
            $db->statement($drop);
        }

        foreach ($this->views as $drop) {
            $db->statement($drop);
        }

        foreach ($this->procedures as $drop) {
            $db->statement($drop);
        }

        foreach ($this->functions as $drop) {
            $db->statement($drop);
        }
    }

    /**
     * Execute every .sql file in a directory, in filename order.
     */
    private function runDirectory($db, string $directory): void
    {
        $files = glob(database_path("sql/{$directory}/*.sql")) ?: [];
        sort($files);

        foreach ($files as $file) {
            $sql = trim((string) file_get_contents($file));

            if ($sql === '') {
                continue;
            }

            $db->unprepared($sql);
        }
    }
};
