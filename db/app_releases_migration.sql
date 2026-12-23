CREATE TABLE IF NOT EXISTS `app_releases` (
  `version_code` int(10) unsigned NOT NULL,
  `version_name` varchar(32) NOT NULL,
  `apk_path` varchar(255) NOT NULL DEFAULT 'downloads/ACLC-Navigation.apk',
  `release_notes` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `released_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`version_code`),
  KEY `app_releases_active_version` (`is_active`,`version_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `app_releases`
  (`version_code`, `version_name`, `apk_path`, `release_notes`, `is_active`)
VALUES
  (2, '1.1', 'downloads/ACLC-Navigation.apk',
   'Campus app update notifications and download support.', 1);
