CREATE TABLE IF NOT EXISTS `#__dinkycal_events` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `alias` VARCHAR(255) NOT NULL DEFAULT '',
    `published` TINYINT NOT NULL DEFAULT 0,
    `ordering` INT NOT NULL DEFAULT 0,
    `created` DATETIME NOT NULL DEFAULT '1000-01-01 00:00:00',
    `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
    `modified` DATETIME NOT NULL DEFAULT '1000-01-01 00:00:00',
    `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_published` (`published`)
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
