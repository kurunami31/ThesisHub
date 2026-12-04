-- =====================================================================
--  sp_assign_adviser
--
--  The transactional core of the system. Assigning an adviser is not one
--  UPDATE — it is four writes that must all happen or none:
--
--    1. close the group's previous assignment (if any)
--    2. insert the new assignment row
--    3. point capstone_groups.adviser_id at the new adviser
--    4. write an audit row
--
--  If step 2 fails because the adviser is full, steps 1 and 3 must not survive.
--  That is what the transaction guarantees, and it is demonstrable: run this
--  against a full adviser and nothing changes.
--
--  FOR UPDATE on the faculty row is what stops two chairs assigning the last
--  slot at the same moment. Without it both would read "4 of 5", both would
--  pass the check, and the adviser would end up with 6 capstone_groups.
--
--  Re-running: DROP PROCEDURE IF EXISTS sp_assign_adviser; first.
-- =====================================================================
CREATE PROCEDURE sp_assign_adviser(
    IN p_group_id   BIGINT UNSIGNED,
    IN p_faculty_id BIGINT UNSIGNED,
    IN p_actor_id   BIGINT UNSIGNED,
    IN p_reason     VARCHAR(255)
)
BEGIN
    DECLARE v_max_advisees INT DEFAULT NULL;
    DECLARE v_active_groups INT DEFAULT 0;
    DECLARE v_previous_adviser BIGINT UNSIGNED DEFAULT NULL;

    -- Any SQL error rolls the whole thing back before it is re-thrown.
    -- The caller sees the error; the database sees no partial state.
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT max_advisees
      INTO v_max_advisees
      FROM faculty_profiles
     WHERE id = p_faculty_id
       FOR UPDATE;

    IF v_max_advisees IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Adviser not found.';
    END IF;

    -- Count other capstone_groups only. Re-assigning a group to the adviser it already
    -- has must not be blocked by its own slot.
    SELECT COUNT(*)
      INTO v_active_groups
      FROM capstone_groups
     WHERE adviser_id = p_faculty_id
       AND status IN ('forming', 'active')
       AND id <> p_group_id;

    IF v_active_groups >= v_max_advisees THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Adviser is at capacity.';
    END IF;

    SELECT faculty_profile_id
      INTO v_previous_adviser
      FROM adviser_assignments
     WHERE group_id = p_group_id
       AND ended_at IS NULL
     LIMIT 1;

    IF v_previous_adviser IS NOT NULL THEN
        UPDATE adviser_assignments
           SET ended_at = NOW()
         WHERE group_id = p_group_id
           AND ended_at IS NULL;
    END IF;

    INSERT INTO adviser_assignments
        (group_id, faculty_profile_id, assigned_by, assigned_at, reason, is_override, created_at, updated_at)
    VALUES
        (p_group_id, p_faculty_id, p_actor_id, NOW(), p_reason, 0, NOW(), NOW());

    UPDATE capstone_groups
       SET adviser_id = p_faculty_id,
           status = 'active'
     WHERE id = p_group_id;

    INSERT INTO audit_logs
        (user_id, action, entity_type, entity_id, old_values, new_values, created_at)
    VALUES
        (p_actor_id, 'adviser.assigned', 'group', p_group_id,
         JSON_OBJECT('previous_adviser', v_previous_adviser),
         JSON_OBJECT('adviser', p_faculty_id, 'reason', p_reason),
         NOW());

    COMMIT;
END;
