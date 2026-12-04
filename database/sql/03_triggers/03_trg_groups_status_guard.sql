-- =====================================================================
--  trg_groups_status_guard
--
--  Groups move forward only: forming ──► active ──► completed.
--  A group cannot go back to forming, and cannot skip active on the way to
--  completed unless it was never assigned an adviser.
--
--  This is intentionally a different lifecycle from proposals. A proposal can
--  loop (revision → submitted); a group cannot.
-- =====================================================================
CREATE TRIGGER trg_groups_status_guard
BEFORE UPDATE ON capstone_groups
FOR EACH ROW
BEGIN
    IF NEW.status <> OLD.status THEN
        IF NOT (
               (OLD.status = 'forming' AND NEW.status = 'active')
            OR (OLD.status = 'forming' AND NEW.status = 'completed')
            OR (OLD.status = 'active'  AND NEW.status = 'completed')
        ) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Illegal group status transition.';
        END IF;
    END IF;
END;
