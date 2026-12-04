-- =====================================================================
--  fn_utilisation_pct
--
--  Small deterministic helper used by v_adviser_load.
--  Kept as a function (not inline arithmetic) because "how full is this
--  adviser" is asked in three places and must always be computed the same way.
--
--  Re-running: DROP FUNCTION IF EXISTS fn_utilisation_pct; first.
-- =====================================================================
CREATE FUNCTION fn_utilisation_pct(p_active INT, p_max INT)
RETURNS DECIMAL(6,2)
DETERMINISTIC
READS SQL DATA
RETURN CASE
    -- Guard against division by zero. A capacity of 0 is rejected by a CHECK
    -- constraint, but the function should not explode if it ever happens.
    WHEN p_max IS NULL OR p_max <= 0 THEN 0.00
    ELSE ROUND((p_active / p_max) * 100, 2)
END;
