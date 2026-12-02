-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Notifications: email digest options in Studio and the Important column of the notifications grid.
SET @iCategId = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_notifications' LIMIT 1);

INSERT IGNORE INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `info`, `type`, `check`, `check_params`, `check_error`, `extra`, `order`) VALUES
('bx_notifications_digest_frequency', 'hourly', @iCategId, '_bx_ntfs_option_digest_frequency', '_bx_ntfs_option_digest_frequency_inf', 'select', '', '', '', 'a:2:{s:6:"module";s:16:"bx_notifications";s:6:"method";s:22:"get_digest_frequencies";}', 60),
('bx_notifications_digest_window', '10', @iCategId, '_bx_ntfs_option_digest_window', '_bx_ntfs_option_digest_window_inf', 'digit', '', '', '', '', 61),
('bx_notifications_digest_hour', '9', @iCategId, '_bx_ntfs_option_digest_hour', '_bx_ntfs_option_digest_hour_inf', 'select', '', '', '', 'a:2:{s:6:"module";s:16:"bx_notifications";s:6:"method";s:16:"get_digest_hours";}', 62),
('bx_notifications_digest_skip_seen', 'on', @iCategId, '_bx_ntfs_option_digest_skip_seen', '_bx_ntfs_option_digest_skip_seen_inf', 'checkbox', '', '', '', '', 63),
('bx_notifications_digest_max_objects', '10', @iCategId, '_bx_ntfs_option_digest_max_objects', '_bx_ntfs_option_digest_max_objects_inf', 'digit', '', '', '', '', 64);

UPDATE `sys_grid_fields` SET `width` = '69%' WHERE `object` = 'bx_notifications_settings_administration' AND `name` = 'title' AND `width` = '79%';

INSERT INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `translatable`, `chars_limit`, `params`, `order`)
SELECT 'bx_notifications_settings_administration', 'important', '_bx_ntfs_grid_column_title_important', '10%', 0, '', '', 30 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_fields` WHERE `object` = 'bx_notifications_settings_administration' AND `name` = 'important');
