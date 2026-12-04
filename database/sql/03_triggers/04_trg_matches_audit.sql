-- =====================================================================
--  trg_matches_audit
--
--  Any similarity score at or above 0.85 is written to the audit log
--  automatically. The application never calls this — it is the database
--  noticing something on its own.
--
--  Why 0.85 and not the 0.70 block threshold? 0.70 is an operational decision
--  the department may tune. 0.85 is close enough to "the same title" that the
--  chair should be able to see it happened without running a report.
-- =====================================================================
CREATE TRIGGER trg_matches_audit
AFTER INSERT ON similarity_matches
FOR EACH ROW
BEGIN
    IF NEW.score >= 0.85 THEN
        INSERT INTO audit_logs
            (user_id, action, entity_type, entity_id, new_values, created_at)
        VALUES
            (NULL, 'similarity.high_match', 'proposal', NEW.proposal_id,
             JSON_OBJECT(
                 'matched_proposal_id', NEW.matched_proposal_id,
                 'score', NEW.score,
                 'algorithm', NEW.algorithm
             ),
             NOW());
    END IF;
END;
