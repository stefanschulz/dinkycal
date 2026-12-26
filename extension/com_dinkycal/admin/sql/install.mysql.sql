CREATE TABLE IF NOT EXISTS `#__dinkycal_events` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `alias` VARCHAR(255) NOT NULL DEFAULT '',
    `category_id` INT UNSIGNED NULL,
    `venue_id` INT UNSIGNED NULL,
    `date_from` DATE NOT NULL DEFAULT '1000-01-01',
    `date_to` DATE NOT NULL DEFAULT '1000-01-01',
    `time_from` TIME NULL,
    `time_to` TIME NULL,
    `description` MEDIUMTEXT NOT NULL,
    `image` VARCHAR(255) NOT NULL DEFAULT '',
    `location` VARCHAR(255) NOT NULL DEFAULT '',
    `address` VARCHAR(255) NOT NULL DEFAULT '',
    `link` VARCHAR(500) NOT NULL DEFAULT '',
    `notice` VARCHAR(16) NOT NULL DEFAULT '',
    `notice_text` VARCHAR(100) NOT NULL DEFAULT '',
    `tour` VARCHAR(32) NOT NULL DEFAULT '',
    `published` TINYINT NOT NULL DEFAULT 0,
    `ordering` INT NOT NULL DEFAULT 0,
    `checked_out` INT UNSIGNED NULL,
    `checked_out_time` DATETIME NULL,
    `created` DATETIME NOT NULL DEFAULT '1000-01-01 00:00:00',
    `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
    `modified` DATETIME NOT NULL DEFAULT '1000-01-01 00:00:00',
    `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_published` (`published`),
    KEY `idx_category` (`category_id`),
    KEY `idx_venue` (`venue_id`),
    KEY `idx_date_from` (`date_from`),
    KEY `idx_published_date_to` (`published`, `date_to`),
    KEY `idx_tour` (`tour`),
    KEY `idx_checked_out` (`checked_out`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `#__dinkycal_venues` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `alias` VARCHAR(255) NOT NULL DEFAULT '',
    `address` VARCHAR(255) NOT NULL DEFAULT '',
    `description` MEDIUMTEXT NOT NULL,
    `map_image` VARCHAR(255) NOT NULL DEFAULT '',
    `lat` DECIMAL(9,6) NULL,
    `lon` DECIMAL(9,6) NULL,
    `map_zoom` TINYINT UNSIGNED NULL,
    `published` TINYINT NOT NULL DEFAULT 0,
    `ordering` INT NOT NULL DEFAULT 0,
    `checked_out` INT UNSIGNED NULL,
    `checked_out_time` DATETIME NULL,
    `created` DATETIME NOT NULL DEFAULT '1000-01-01 00:00:00',
    `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
    `modified` DATETIME NOT NULL DEFAULT '1000-01-01 00:00:00',
    `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_published` (`published`),
    KEY `idx_checked_out` (`checked_out`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `#__dinkycal_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `alias` VARCHAR(255) NOT NULL DEFAULT '',
    `description` MEDIUMTEXT NOT NULL,
    `published` TINYINT NOT NULL DEFAULT 0,
    `ordering` INT NOT NULL DEFAULT 0,
    `checked_out` INT UNSIGNED,
    `checked_out_time` DATETIME,
    `created` DATETIME NOT NULL DEFAULT '1000-01-01 00:00:00',
    `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
    `modified` DATETIME NOT NULL DEFAULT '1000-01-01 00:00:00',
    `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_published` (`published`),
    KEY `idx_checked_out` (`checked_out`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

CREATE TABLE IF NOT EXISTS `#__dinkycal_migration_map` (
    `source` VARCHAR(32) NOT NULL,
    `source_type` VARCHAR(32) NOT NULL,
    `source_key` VARCHAR(191) NOT NULL,
    `target_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`source`, `source_type`, `source_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
