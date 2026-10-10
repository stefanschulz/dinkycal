ALTER TABLE `#__dinkycal_events`
    ADD COLUMN `link` VARCHAR(500) NOT NULL DEFAULT '' AFTER `address`;
