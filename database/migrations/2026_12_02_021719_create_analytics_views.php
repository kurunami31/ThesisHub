<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Drop existing objects if they exist (procedure, trigger, views)
        DB::statement('DROP PROCEDURE IF EXISTS `sp_term_activity`');
        DB::statement('DROP TRIGGER IF EXISTS `trg_users_role_audit`');
        DB::statement('DROP VIEW IF EXISTS `v_proposal_decision_times`');
        DB::statement('DROP VIEW IF EXISTS `v_similarity_distribution`');
        DB::statement('DROP VIEW IF EXISTS `v_admin_user_overview`');
        DB::statement('DROP VIEW IF EXISTS `v_term_activity`');
        DB::statement('DROP VIEW IF EXISTS `v_adviser_workload`');

        // 1. Proposal decision times (for funnel / median time-to-decision)
        DB::statement('
            CREATE VIEW `v_proposal_decision_times` AS
            SELECT
                p.`id` AS `proposal_id`,
                p.`group_id`,
                p.`status`,
                p.`submitted_at`,
                p.`decided_at`,
                p.`decided_by`,
                u.`name` AS `decider_name`,
                u.`role` AS `decider_role`,
                DATEDIFF(p.`decided_at`, p.`submitted_at`) AS `days_to_decision`,
                CASE
                    WHEN p.`status` = "approved" THEN "approved"
                    WHEN p.`status` = "rejected" THEN "rejected"
                    WHEN p.`status` = "revision" THEN "revision"
                    ELSE "pending"
                END AS `outcome`
            FROM `proposals` p
            LEFT JOIN `users` u ON p.`decided_by` = u.`id`
            WHERE p.`submitted_at` IS NOT NULL
        ');

        // 2. Similarity distribution
        DB::statement('
            CREATE VIEW `v_similarity_distribution` AS
            SELECT
                CASE
                    WHEN m.`score` >= 0.70 THEN "block"
                    WHEN m.`score` >= 0.45 THEN "warn"
                    ELSE "clear"
                END AS `verdict`,
                COUNT(*) AS `count`,
                ROUND(AVG(m.`score`), 4) AS `avg_score`,
                ROUND(MIN(m.`score`), 4) AS `min_score`,
                ROUND(MAX(m.`score`), 4) AS `max_score`
            FROM `similarity_matches` m
            GROUP BY `verdict`
        ');

        // 3. Admin user overview
        DB::statement('
            CREATE VIEW `v_admin_user_overview` AS
            SELECT
                u.`id`,
                u.`name`,
                u.`email`,
                u.`role`,
                u.`is_active`,
                u.`last_login_at`,
                u.`created_at`,
                sp.`program_id`,
                p.`code` AS `program_code`,
                fp.`department_id`,
                d.`code` AS `department_code`,
                fp.`employee_number`,
                fp.`academic_rank`,
                fp.`max_advisees`,
                COALESCE(
                    (SELECT COUNT(*) FROM `capstone_groups` cg
                     WHERE cg.`adviser_id` = fp.`id` AND cg.`status` IN ("forming", "active")),
                    0
                ) AS `current_advisees`,
                (CAST(fp.`max_advisees` AS SIGNED) - COALESCE(
                    (SELECT COUNT(*) FROM `capstone_groups` cg
                     WHERE cg.`adviser_id` = fp.`id` AND cg.`status` IN ("forming", "active")),
                    0
                )) AS `slots_remaining`
            FROM `users` u
            LEFT JOIN `student_profiles` sp ON u.`id` = sp.`user_id`
            LEFT JOIN `programs` p ON sp.`program_id` = p.`id`
            LEFT JOIN `faculty_profiles` fp ON u.`id` = fp.`user_id`
            LEFT JOIN `departments` d ON fp.`department_id` = d.`id`
        ');

        // 4. Term activity summary
        DB::statement('
            CREATE VIEW `v_term_activity` AS
            SELECT
                at.`id` AS `term_id`,
                at.`school_year`,
                at.`semester`,
                at.`is_active`,
                COUNT(DISTINCT cg.`id`) AS `total_groups`,
                COUNT(DISTINCT CASE WHEN cg.`status` IN ("forming", "active") THEN cg.`id` END) AS `active_groups`,
                COUNT(DISTINCT CASE WHEN cg.`adviser_id` IS NOT NULL THEN cg.`id` END) AS `assigned_groups`,
                COUNT(DISTINCT prop.`id`) AS `total_proposals`,
                COUNT(DISTINCT CASE WHEN prop.`status` = "draft" THEN prop.`id` END) AS `draft_proposals`,
                COUNT(DISTINCT CASE WHEN prop.`status` IN ("submitted", "under_review") THEN prop.`id` END) AS `pending_proposals`,
                COUNT(DISTINCT CASE WHEN prop.`status` = "approved" THEN prop.`id` END) AS `approved_proposals`,
                COUNT(DISTINCT CASE WHEN prop.`status` = "rejected" THEN prop.`id` END) AS `rejected_proposals`,
                COUNT(DISTINCT CASE WHEN prop.`status` = "revision" THEN prop.`id` END) AS `revision_proposals`
            FROM `academic_terms` at
            LEFT JOIN `capstone_groups` cg ON at.`id` = cg.`academic_term_id`
            LEFT JOIN `proposals` prop ON cg.`id` = prop.`group_id`
            GROUP BY at.`id`, at.`school_year`, at.`semester`, at.`is_active`
        ');

        // 5. Adviser workload
        DB::statement('
            CREATE VIEW `v_adviser_workload` AS
            SELECT
                fp.`id` AS `faculty_profile_id`,
                u.`name` AS `adviser_name`,
                u.`email` AS `adviser_email`,
                d.`code` AS `department_code`,
                fp.`academic_rank`,
                fp.`max_advisees`,
                COUNT(DISTINCT cg.`id`) AS `current_load`,
                (CAST(fp.`max_advisees` AS SIGNED) - CAST(COUNT(DISTINCT cg.`id`) AS SIGNED)) AS `slots_remaining`,
                CASE
                    WHEN fp.`max_advisees` > 0 THEN ROUND(COUNT(DISTINCT cg.`id`) / fp.`max_advisees` * 100, 1)
                    ELSE 0
                END AS `utilisation_pct`,
                GROUP_CONCAT(DISTINCT s.`name` ORDER BY s.`name` SEPARATOR ", ") AS `specializations`
            FROM `faculty_profiles` fp
            JOIN `users` u ON fp.`user_id` = u.`id`
            LEFT JOIN `departments` d ON fp.`department_id` = d.`id`
            LEFT JOIN `capstone_groups` cg ON fp.`id` = cg.`adviser_id` AND cg.`status` IN ("forming", "active")
            LEFT JOIN `faculty_specializations` fs ON fp.`id` = fs.`faculty_profile_id`
            LEFT JOIN `specializations` s ON fs.`specialization_id` = s.`id`
            WHERE u.`role` IN ("adviser", "chair") AND u.`is_active` = 1
            GROUP BY fp.`id`, u.`name`, u.`email`, d.`code`, fp.`academic_rank`, fp.`max_advisees`
        ');

        // Stored procedure: term activity details
        DB::statement('
            CREATE PROCEDURE `sp_term_activity`(IN p_term_id INT)
            BEGIN
                SELECT
                    at.`school_year`,
                    at.`semester`,
                    at.`starts_on`,
                    at.`ends_on`,
                    at.`is_active`,
                    at.`submission_opens_at`,
                    at.`submission_closes_at`,
                    COUNT(DISTINCT cg.`id`) AS `total_groups`,
                    COUNT(DISTINCT CASE WHEN cg.`status` IN ("forming", "active") THEN cg.`id` END) AS `active_groups`,
                    COUNT(DISTINCT CASE WHEN cg.`adviser_id` IS NOT NULL THEN cg.`id` END) AS `assigned_groups`,
                    COUNT(DISTINCT prop.`id`) AS `total_proposals`,
                    COUNT(DISTINCT CASE WHEN prop.`status` = "draft" THEN prop.`id` END) AS `draft_proposals`,
                    COUNT(DISTINCT CASE WHEN prop.`status` IN ("submitted", "under_review") THEN prop.`id` END) AS `pending_proposals`,
                    COUNT(DISTINCT CASE WHEN prop.`status` = "approved" THEN prop.`id` END) AS `approved_proposals`,
                    COUNT(DISTINCT CASE WHEN prop.`status` = "rejected" THEN prop.`id` END) AS `rejected_proposals`,
                    COUNT(DISTINCT CASE WHEN prop.`status` = "revision" THEN prop.`id` END) AS `revision_proposals`,
                    ROUND(AVG(CASE WHEN prop.`decided_at` IS NOT NULL THEN DATEDIFF(prop.`decided_at`, prop.`submitted_at`) END), 1) AS `avg_days_to_decision`
                FROM `academic_terms` at
                LEFT JOIN `capstone_groups` cg ON at.`id` = cg.`academic_term_id`
                LEFT JOIN `proposals` prop ON cg.`id` = prop.`group_id`
                WHERE at.`id` = p_term_id
                GROUP BY at.`id`;
            END
        ');

        // Trigger: audit role changes at DB level
        DB::statement('
            CREATE TRIGGER `trg_users_role_audit`
            AFTER UPDATE ON `users`
            FOR EACH ROW
            BEGIN
                IF OLD.`role` != NEW.`role` THEN
                    INSERT INTO `audit_logs` (`user_id`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `created_at`)
                    VALUES (
                        NEW.`id`,
                        "user.role_changed",
                        "user",
                        NEW.`id`,
                        JSON_OBJECT("role", OLD.`role`),
                        JSON_OBJECT("role", NEW.`role`),
                        NOW()
                    );
                END IF;
            END
        ');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS `trg_users_role_audit`');
        DB::statement('DROP PROCEDURE IF EXISTS `sp_term_activity`');
        DB::statement('DROP VIEW IF EXISTS `v_adviser_workload`');
        DB::statement('DROP VIEW IF EXISTS `v_term_activity`');
        DB::statement('DROP VIEW IF EXISTS `v_admin_user_overview`');
        DB::statement('DROP VIEW IF EXISTS `v_similarity_distribution`');
        DB::statement('DROP VIEW IF EXISTS `v_proposal_decision_times`');
    }
};
