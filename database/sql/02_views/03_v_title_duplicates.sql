-- =====================================================================
--  v_title_duplicates
--
--  Business question: "Which titles collided, and across which terms?"
--
--  Only scores at or above the block threshold appear. This is the view the
--  chair opens when a student asks "why was my title rejected?" — it shows the
--  exact archived title that matched, not just a number.
-- =====================================================================
CREATE OR REPLACE VIEW v_title_duplicates AS
SELECT
    sm.id                       AS match_id,
    sm.algorithm,
    sm.score,
    p1.id                       AS proposal_a_id,
    p1.title                    AS title_a,
    p2.id                       AS proposal_b_id,
    p2.title                    AS title_b,
    g1.code                     AS group_a,
    g2.code                     AS group_b,
    t1.school_year              AS term_a,
    t2.school_year              AS term_b
FROM similarity_matches sm
JOIN proposals      p1 ON p1.id = sm.proposal_id
JOIN proposals      p2 ON p2.id = sm.matched_proposal_id
JOIN capstone_groups         g1 ON g1.id = p1.group_id
JOIN capstone_groups         g2 ON g2.id = p2.group_id
JOIN academic_terms t1 ON t1.id = g1.academic_term_id
JOIN academic_terms t2 ON t2.id = g2.academic_term_id
WHERE sm.score >= 0.70
ORDER BY sm.score DESC;
