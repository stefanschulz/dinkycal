ALTER TABLE `#__dinkycal_events`
    ADD COLUMN `cancelled` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `link`;
