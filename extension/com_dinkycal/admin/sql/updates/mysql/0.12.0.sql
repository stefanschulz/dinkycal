ALTER TABLE `#__dinkycal_events`
    ADD COLUMN `notice` VARCHAR(16) NOT NULL DEFAULT '' AFTER `link`,
    ADD COLUMN `notice_text` VARCHAR(100) NOT NULL DEFAULT '' AFTER `notice`;

UPDATE `#__dinkycal_events`
    SET `notice` = 'cancelled', `notice_text` = `cancelled_label`
    WHERE `cancelled` = 1;

ALTER TABLE `#__dinkycal_events`
    DROP COLUMN `cancelled`,
    DROP COLUMN `cancelled_label`;
