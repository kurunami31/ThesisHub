-- =====================================================================
--  v_adviser_load
--
--  Business question: "Who is overloaded, and who still has room?"
--
--  The chair screen is rendered from this view rather than from Eloquent,
--  because the same numbers appear in the reports module and in the API. One
--  definition means the dashboard and the report can never disagree.
-- =====================================================================
CREATE OR REPLACE VIEW v_adviser_load AS
SELECT
    fp.id                                   AS faculty_profile_id,
    u.name                                  AS adviser_name,
    u.email                                 AS adviser_email,
    d.code                                  AS department_code,
    fp.max_advisees,
    COUNT(DISTINCT g.id)                    AS active_groups,
    (CAST(fp.max_advisees AS SIGNED) - CAST(COUNT(DISTINCT g.id) AS SIGNED)) AS slots_remaining,
    fn_utilisation_pct(COUNT(DISTINCT g.id), fp.max_advisees) AS utilisation_pct
FROM faculty_profiles fp
JOIN users       u ON u.id = fp.user_id
JOIN departments d ON d.id = fp.department_id
LEFT JOIN capstone_groups g
       ON g.adviser_id = fp.id
      AND g.status IN ('forming', 'active')
WHERE u.is_active = 1
GROUP BY fp.id, u.name, u.email, d.code, fp.max_advisees
ORDER BY utilisation_pct DESC, u.name ASC;
