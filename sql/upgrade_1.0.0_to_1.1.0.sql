-- ============================================================
-- VocLab database upgrade from version 1.0.0 to 1.1.0
--
-- Adds a mandatory and unique alias to each vocabulary.
-- Existing vocabularies receive an alias based on their ID.
-- Adds optional JSON settings for each vocabulary.
-- ============================================================

ALTER TABLE voclab_vocabularies
    ADD COLUMN alias VARCHAR(64)
    CHARACTER SET ascii COLLATE ascii_general_ci
    NULL AFTER created_by;

UPDATE voclab_vocabularies
    SET alias = CONCAT('voc', id),
        updated_at = updated_at
    WHERE alias IS NULL;

ALTER TABLE voclab_vocabularies
    MODIFY COLUMN alias VARCHAR(64)
    CHARACTER SET ascii COLLATE ascii_general_ci
    NOT NULL,
    ADD UNIQUE INDEX uq_voclab_vocabularies_alias (alias);

ALTER TABLE voclab_vocabularies
    ADD COLUMN settings JSON NULL AFTER import_report;