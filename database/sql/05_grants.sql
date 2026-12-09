-- =====================================================================
--  ThesisHub — reporting grants
--
--  Run ONCE as a MySQL administrator (root) AFTER `php artisan migrate`.
--  The views do not exist at bootstrap time, so this cannot live in
--  00_setup_database.sql.
--
--  The report account gets SELECT on the reporting views and nothing else.
--  It cannot read users, password hashes, sessions, audit logs, or any base
--  table. That is the point of the split: the export endpoints can be given
--  a credential that is useless if it leaks.
--
--  Re-running this file is safe: REVOKE clears any previous grant, then the
--  same list is applied again.
-- =====================================================================

REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'thesishub_report'@'localhost';

GRANT SELECT ON `thesishub`.`v_adviser_load`             TO 'thesishub_report'@'localhost';
GRANT SELECT ON `thesishub`.`v_adviser_workload`         TO 'thesishub_report'@'localhost';
GRANT SELECT ON `thesishub`.`v_eligible_advisers`        TO 'thesishub_report'@'localhost';
GRANT SELECT ON `thesishub`.`v_proposal_review_queue`    TO 'thesishub_report'@'localhost';
GRANT SELECT ON `thesishub`.`v_proposal_decision_times`  TO 'thesishub_report'@'localhost';
GRANT SELECT ON `thesishub`.`v_similarity_distribution`  TO 'thesishub_report'@'localhost';
GRANT SELECT ON `thesishub`.`v_term_funnel`              TO 'thesishub_report'@'localhost';
GRANT SELECT ON `thesishub`.`v_term_activity`            TO 'thesishub_report'@'localhost';
GRANT SELECT ON `thesishub`.`v_title_duplicates`         TO 'thesishub_report'@'localhost';
GRANT SELECT ON `thesishub`.`v_admin_user_overview`      TO 'thesishub_report'@'localhost';
GRANT SELECT ON `thesishub`.`v_report_proposal_summary`  TO 'thesishub_report'@'localhost';
GRANT SELECT ON `thesishub`.`v_report_similarity`        TO 'thesishub_report'@'localhost';

FLUSH PRIVILEGES;

-- Evidence for the documentation.
SHOW GRANTS FOR 'thesishub_report'@'localhost';
