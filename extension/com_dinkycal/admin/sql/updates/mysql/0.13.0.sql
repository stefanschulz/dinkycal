ALTER TABLE `#__dinkycal_events`
    ADD COLUMN `tour` VARCHAR(32) NOT NULL DEFAULT '' AFTER `notice_text`,
    ADD INDEX `idx_tour` (`tour`);
