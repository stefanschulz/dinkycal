ALTER TABLE `#__dinkycal_events`
    ADD COLUMN `cancelled_label` VARCHAR(100) NOT NULL DEFAULT '' AFTER `cancelled`;
