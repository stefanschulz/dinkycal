CREATE TABLE IF NOT EXISTS `#__dinkycal_tags` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `alias` VARCHAR(255) NOT NULL DEFAULT '',
    `description` MEDIUMTEXT NOT NULL,
    `published` TINYINT NOT NULL DEFAULT 1,
    `checked_out` INT UNSIGNED NULL,
    `checked_out_time` DATETIME NULL,
    `created` DATETIME NOT NULL DEFAULT '1000-01-01 00:00:00',
    `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
    `modified` DATETIME NOT NULL DEFAULT '1000-01-01 00:00:00',
    `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_alias` (`alias`),
    KEY `idx_published` (`published`),
    KEY `idx_checked_out` (`checked_out`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `#__dinkycal_event_tag_map` (
    `event_id` INT UNSIGNED NOT NULL,
    `tag_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`event_id`, `tag_id`),
    KEY `idx_tag` (`tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
