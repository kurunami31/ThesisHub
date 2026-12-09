-- =====================================================================
--  v_report_similarity
--
--  Business question: "Which titles collided with which archive titles?"
--
--  Read model behind the chair's Similarity export. Both sides of every
--  match are resolved to a title and group code here, so the report can run
--  on the read-only report connection without scanning proposals itself.
--  The 30% floor and the blocking/warning flags are policy and stay in the
--  application, not in the view.
-- =====================================================================
CREATE OR REPLACE VIEW v_report_similarity AS
SELECT
    sm.id                AS match_id,
    g1.academic_term_id  AS term_id,
    p1.title             AS proposal_title,
    g1.code              AS proposal_group_code,
    p2.title             AS matched_title,
    g2.code              AS matched_group_code,
    sm.algorithm,
    sm.score,
    sm.computed_at
FROM similarity_matches sm
JOIN proposals      p1 ON p1.id = sm.proposal_id
JOIN capstone_groups g1 ON g1.id = p1.group_id
JOIN proposals      p2 ON p2.id = sm.matched_proposal_id
JOIN capstone_groups g2 ON g2.id = p2.group_id;
