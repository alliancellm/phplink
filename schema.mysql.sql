-- phplink MySQL Schema (InfinityFree / MySQL 5.7+ / MariaDB 10.3+)
-- Import via phpMyAdmin or let the app create tables automatically on first boot.

CREATE TABLE IF NOT EXISTS `users` (
  `id` CHAR(36) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `links` (
  `id` CHAR(36) NOT NULL,
  `original_url` TEXT NOT NULL,
  `short_code` VARCHAR(32) NOT NULL,
  `user_id` CHAR(36) DEFAULT NULL,
  `clicks` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_links_short_code` (`short_code`),
  KEY `idx_links_user_id` (`user_id`),
  CONSTRAINT `fk_links_user_id`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `analytics` (
  `id` CHAR(36) NOT NULL,
  `link_id` CHAR(36) NOT NULL,
  `os` VARCHAR(64) DEFAULT NULL,
  `os_version` VARCHAR(64) DEFAULT NULL,
  `browser` VARCHAR(64) DEFAULT NULL,
  `browser_version` VARCHAR(64) DEFAULT NULL,
  `device_type` VARCHAR(32) DEFAULT NULL,
  `referrer` VARCHAR(512) DEFAULT NULL,
  `ip` VARCHAR(64) DEFAULT NULL,
  `country` VARCHAR(64) DEFAULT NULL,
  `city` VARCHAR(128) DEFAULT NULL,
  `isp` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_analytics_link_id` (`link_id`),
  KEY `idx_analytics_created_at` (`created_at`),
  CONSTRAINT `fk_analytics_link_id`
    FOREIGN KEY (`link_id`) REFERENCES `links` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
