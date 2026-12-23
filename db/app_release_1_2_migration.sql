INSERT INTO `app_releases`
  (`version_code`, `version_name`, `apk_path`, `release_notes`, `is_active`)
VALUES
  (3, '1.2', 'downloads/ACLC-Navigation.apk',
   'Opens the campus website directly in the app.', 1)
ON DUPLICATE KEY UPDATE
  `version_name` = VALUES(`version_name`),
  `apk_path` = VALUES(`apk_path`),
  `release_notes` = VALUES(`release_notes`),
  `is_active` = VALUES(`is_active`);
