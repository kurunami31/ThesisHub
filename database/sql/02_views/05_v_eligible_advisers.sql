-- =====================================================================
--  v_eligible_advisers
--
--  Business question: "Who can actually take this group right now?"
--
--  Filters to advisers with at least one free slot. The UI then ranks the
--  remainder by specialization match, which is a separate concern and stays
--  in PHP — the view answers "available", not "best".
-- =====================================================================
CREATE OR REPLACE VIEW v_eligible_advisers AS
SELECT
    fp.id            AS faculty_profile_id,
    u.name           AS adviser_name,
    d.code           AS department_code,
    fp.max_advisees,
    COUNT(DISTINCT g.id) AS active_groups,
    (CAST(fp.max_advisees AS SIGNED) - CAST(COUNT(DISTINCT g.id) AS SIGNED)) AS slots_remaining
FROM faculty_profiles fp
JOIN users       u ON u.id = fp.user_id
JOIN departments d ON d.id = fp.department_id
LEFT JOIN capstone_groups g
       ON g.adviser_id = fp.id
      AND g.status IN ('forming', 'active')
WHERE u.is_active = 1
GROUP BY fp.id, u.name, d.code, fp.max_advisees
HAVING slots_remaining > 0
ORDER BY slots_remaining DESC;
