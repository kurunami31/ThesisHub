-- =====================================================================
--  sp_find_similar_titles
--
--  Answers: "which archived titles overlap with this one, and by how much?"
--
--  This is the same Jaccard index the PHP engine computes, expressed as a set
--  operation over proposal_tokens. Having both is deliberate: the PHP version
--  gives instant feedback while typing, and this version proves the score can
--  be reproduced inside the database for audit and reporting.
--
--  Jaccard = |A ∩ B| / |A ∪ B|
--          = shared / (size_a + size_b - shared)
--
--  Re-running: DROP PROCEDURE IF EXISTS sp_find_similar_titles; first.
-- =====================================================================
CREATE PROCEDURE sp_find_similar_titles(
    IN p_proposal_id BIGINT UNSIGNED,
    IN p_limit INT
)
BEGIN
    WITH source_tokens AS (
        SELECT token
        FROM proposal_tokens
        WHERE proposal_id = p_proposal_id
    ),
    shared AS (
        SELECT pt.proposal_id AS matched_proposal_id,
               COUNT(*)      AS shared_tokens
        FROM proposal_tokens pt
        JOIN source_tokens src ON src.token = pt.token
        WHERE pt.proposal_id <> p_proposal_id
        GROUP BY pt.proposal_id
    )
    SELECT
        s.matched_proposal_id,
        p.title,
        s.shared_tokens,
        (SELECT COUNT(*) FROM proposal_tokens t WHERE t.proposal_id = p_proposal_id) AS source_size,
        (SELECT COUNT(*) FROM proposal_tokens t WHERE t.proposal_id = s.matched_proposal_id) AS matched_size,
        ROUND(
            s.shared_tokens /
            NULLIF(
                (SELECT COUNT(*) FROM proposal_tokens t WHERE t.proposal_id = p_proposal_id)
                + (SELECT COUNT(*) FROM proposal_tokens t WHERE t.proposal_id = s.matched_proposal_id)
                - s.shared_tokens,
                0
            ),
            4
        ) AS jaccard
    FROM shared s
    JOIN proposals p ON p.id = s.matched_proposal_id
    ORDER BY jaccard DESC, p.id ASC
    LIMIT p_limit;
END;
