-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_photos_share_gps', '', `id`, '_bx_photos_option_share_gps', 'checkbox', '', '', '', 3
FROM `sys_options_categories`
WHERE `name` = 'bx_photos' AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_photos_share_gps');
