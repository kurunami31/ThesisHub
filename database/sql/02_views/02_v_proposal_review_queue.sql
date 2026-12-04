-- =====================================================================
--  v_proposal_review_queue
--
--  Business question: "What is waiting for a decision, and how long has it
--  been waiting?"
--
--  days_waiting is computed here rather than in PHP so that the API, the
--  chair screen and the exported CSV all agree on what "waiting" means.
--  A proposal submitted today shows 0, not 1 — DATEDIFF on DATE() avoids the
--  off-by-one that a naive timestamp subtraction produces.
-- =====================================================================
CREATE OR REPLACE VIEW v_proposal_review_queue AS
SELECT
    p.id                                    AS proposal_id,
    p.title,
    p.status,
    p.version,
    p.submitted_at,
    DATEDIFF(CURDATE(), DATE(p.submitted_at)) AS days_waiting,
    g.code                                  AS group_code,
    pr.code                                 AS program_code,
    u.name                                  AS leader_name,
    p.similarity_score,
    (
        SELECT MAX(sm.score)
        FROM similarity_matches sm
        WHERE sm.proposal_id = p.id
    )                                       AS top_match_score
FROM proposals p
JOIN capstone_groups          g  ON g.id  = p.group_id
JOIN programs        pr ON pr.id = g.program_id
JOIN student_profiles sp ON sp.id = g.leader_student_id
JOIN users           u  ON u.id  = sp.user_id
WHERE p.status IN ('submitted', 'under_review')
ORDER BY p.submitted_at ASC;
