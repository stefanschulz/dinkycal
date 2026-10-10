CREATE TABLE IF NOT EXISTS `#__dinkycal_migration_map` (
    `source` VARCHAR(32) NOT NULL,
    `source_type` VARCHAR(32) NOT NULL,
    `source_key` VARCHAR(191) NOT NULL,
    `target_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`source`, `source_type`, `source_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
