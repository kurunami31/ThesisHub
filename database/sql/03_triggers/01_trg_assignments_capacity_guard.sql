-- =====================================================================
--  trg_assignments_capacity_guard
--
--  Defence in depth. The service layer checks capacity, and sp_assign_adviser
--  checks it again inside its transaction. This trigger is the third gate: it
--  fires on any INSERT into adviser_assignments, including one issued from
--  raw SQL or a forgotten code path.
--
--  Note it counts rows in adviser_assignments, not capstone_groups. A trigger on a
--  table that reads the same table would risk MySQL's "table already used by
--  statement" error; counting assignments is both safe and more accurate,
--  because the assignment row is the real record of who advises whom. Completed
--  groups are excluded, matching the load board view: they no longer consume a
--  slot even if their assignment row has not been closed.
--
--  An explicit chair override (is_override = 1) is allowed through and is
--  recorded on the assignment row, so the exception is auditable.
-- =====================================================================
CREATE TRIGGER trg_assignments_capacity_guard
BEFORE INSERT ON adviser_assignments
FOR EACH ROW
BEGIN
    DECLARE v_max    INT DEFAULT NULL;
    DECLARE v_active INT DEFAULT 0;

    SELECT max_advisees INTO v_max
      FROM faculty_profiles
     WHERE id = NEW.faculty_profile_id;

    SELECT COUNT(*) INTO v_active
      FROM adviser_assignments aa
      JOIN capstone_groups cg ON cg.id = aa.group_id
     WHERE aa.faculty_profile_id = NEW.faculty_profile_id
       AND aa.ended_at IS NULL
       AND cg.status IN ('forming', 'active');

    IF v_max IS NOT NULL AND v_active >= v_max AND NEW.is_override = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Adviser is at capacity. Assignment rejected by trigger.';
    END IF;
END;
