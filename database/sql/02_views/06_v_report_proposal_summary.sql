-- =====================================================================
--  v_report_proposal_summary
--
--  Business question: "What is the state of every proposal this term?"
--
--  This is the read model behind the chair's Proposal Summary export. It
--  joins the proposal to its group, program, track and deciding chair so the
--  export never has to touch the base tables. The report user is granted
--  SELECT on this view and nothing else, which is what lets the export run
--  as a read-only account.
--
--  Status is returned raw. The human label and badge tone belong to the
--  ProposalStatus enum, so the wording stays in one place instead of being
--  duplicated in SQL.
-- =====================================================================
CREATE OR REPLACE VIEW v_report_proposal_summary AS
SELECT
    p.id                     AS proposal_id,
    g.academic_term_id       AS term_id,
    p.title,
    g.code                   AS group_code,
    pr.code                  AS program_code,
    sp.name                  AS specialization_name,
    p.status,
    p.version,
    p.similarity_score,
    p.submitted_at,
    p.decided_at,
    du.name                  AS decided_by_name,
    p.decision_notes
FROM proposals      p
JOIN capstone_groups g  ON g.id  = p.group_id
JOIN programs        pr ON pr.id = g.program_id
LEFT JOIN specializations sp ON sp.id = p.specialization_id
LEFT JOIN users           du ON du.id = p.decided_by;
