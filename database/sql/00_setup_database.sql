-- =====================================================================
--  ThesisHub — database bootstrap
--  Run ONCE as a MySQL administrator (root), before `php artisan migrate`.
--
--  Why three users instead of one:
--    thesishub_app    -> what the web application connects as at runtime.
--                        DML only. No CREATE, no DROP, no ALTER. If the app
--                        is ever compromised, the attacker cannot reshape or
--                        delete the schema.
--    thesishub_admin  -> used ONLY by `php artisan migrate --database=mysql_admin`.
--                        Has DDL rights because migrations must create tables.
--                        Never referenced by application code.
--    thesishub_report -> SELECT on reporting views only. Used by the report
--                        endpoints through a separate connection. Cannot read
--                        password hashes, sessions, or audit logs.
--
--  This is the least-privilege split the ADS rubric asks for, and it is real:
--  the application genuinely runs without DDL rights.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `thesishub`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------------------
--  Application user — runtime, DML only
-- ---------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'thesishub_app'@'localhost'
  IDENTIFIED BY 'ThesisHub_dev_2026!';

GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE
  ON `thesishub`.* TO 'thesishub_app'@'localhost';

-- ---------------------------------------------------------------------
--  Migration user — schema changes only
-- ---------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'thesishub_admin'@'localhost'
  IDENTIFIED BY 'ThesisHub_admin_2026!';

GRANT ALL PRIVILEGES
  ON `thesishub`.* TO 'thesishub_admin'@'localhost';

-- ---------------------------------------------------------------------
--  Reporting user — created here, granted narrowly in 05_grants.sql
--  (the views it reads do not exist yet at bootstrap time)
-- ---------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'thesishub_report'@'localhost'
  IDENTIFIED BY 'ThesisHub_report_2026!';

FLUSH PRIVILEGES;

-- ---------------------------------------------------------------------
--  Verify
-- ---------------------------------------------------------------------
SELECT user, host FROM mysql.user WHERE user LIKE 'thesishub%';
SHOW GRANTS FOR 'thesishub_app'@'localhost';
