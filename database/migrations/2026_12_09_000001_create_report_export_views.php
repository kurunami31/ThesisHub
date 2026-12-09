<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Installs the two read models used by the chair's CSV/PDF exports.
 *
 * The SQL lives in database/sql/02_views so the same file that the migration
 * runs is also the file the instructor can read in Appendix B. Only these two
 * views are applied here; the five views that shipped with the original
 * schema are installed by 2026_12_02_000201_create_database_objects.
 *
 * Runs on the admin connection because the application user intentionally has
 * no CREATE VIEW privilege.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private array $views = [
        '06_v_report_proposal_summary.sql',
        '07_v_report_similarity.sql',
    ];

    public function up(): void
    {
        $db = DB::connection('mysql_admin');

        foreach ($this->views as $file) {
            $sql = trim((string) file_get_contents(database_path("sql/02_views/{$file}")));

            if ($sql !== '') {
                $db->unprepared($sql);
            }
        }
    }

    public function down(): void
    {
        $db = DB::connection('mysql_admin');

        $db->statement('DROP VIEW IF EXISTS v_report_proposal_summary');
        $db->statement('DROP VIEW IF EXISTS v_report_similarity');
    }
};
