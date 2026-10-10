ALTER TABLE `#__dinkycal_events`
    ADD INDEX `idx_published_date_to` (`published`, `date_to`);
