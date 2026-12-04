-- =====================================================================
--  trg_proposals_status_guard
--
--  The proposal lifecycle, enforced by the database:
--
--      draft ──► submitted ──► under_review ──► approved
--                    ▲              │           rejected
--                    └── revision ◄─┘
--
--  ProposalStateMachine holds the same table in PHP so the UI can hide
--  impossible buttons. The trigger exists so that an illegal transition is
--  refused even when it arrives through raw SQL — a state machine that only
--  exists in application code is a suggestion, not a rule.
-- =====================================================================
CREATE TRIGGER trg_proposals_status_guard
BEFORE UPDATE ON proposals
FOR EACH ROW
BEGIN
    IF NEW.status <> OLD.status THEN
        IF NOT (
               (OLD.status = 'draft'        AND NEW.status = 'submitted')
            OR (OLD.status = 'submitted'    AND NEW.status = 'under_review')
            OR (OLD.status = 'under_review' AND NEW.status IN ('approved', 'rejected', 'revision'))
            OR (OLD.status = 'revision'     AND NEW.status = 'submitted')
        ) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Illegal proposal status transition.';
        END IF;
    END IF;
END;
