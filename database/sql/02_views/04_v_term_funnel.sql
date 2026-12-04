-- =====================================================================
--  v_term_funnel
--
--  Business question: "How many proposals per program actually make it
--  through, and how long does a decision take?"
--
--  Conditional aggregation (SUM(status = 'approved')) is used instead of five
--  separate queries because it reads the table once and keeps every count on
--  the same row. NULLIF protects the approval_rate division.
-- =====================================================================
CREATE OR REPLACE VIEW v_term_funnel AS
SELECT
    t.id                                            AS term_id,
    t.school_year,
    t.semester,
    pr.code                                         AS program_code,
    COUNT(p.id)                                     AS total_proposals,
    SUM(p.status = 'submitted')                     AS submitted,
    SUM(p.status = 'under_review')                  AS under_review,
    SUM(p.status = 'approved')                      AS approved,
    SUM(p.status = 'rejected')                      AS rejected,
    SUM(p.status = 'revision')                      AS revision,
    ROUND(100 * SUM(p.status = 'approved') / NULLIF(COUNT(p.id), 0), 2) AS approval_rate,
    ROUND(AVG(
        CASE WHEN p.decided_at IS NOT NULL
             THEN DATEDIFF(p.decided_at, p.submitted_at)
        END
    ), 1)                                           AS avg_decision_days
FROM academic_terms t
JOIN capstone_groups   g  ON g.academic_term_id = t.id
JOIN programs pr ON pr.id = g.program_id
LEFT JOIN proposals p ON p.group_id = g.id
GROUP BY t.id, t.school_year, t.semester, pr.code
ORDER BY t.school_year DESC, t.semester, pr.code;
