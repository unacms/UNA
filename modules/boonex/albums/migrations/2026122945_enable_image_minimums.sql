-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_albums_min_image_width', '0', c.`id`, '_sys_option_image_min_width', 'digit', '', '', '', 3
FROM `sys_options_categories` c INNER JOIN `sys_options_types` t ON c.`type_id` = t.`id`
WHERE t.`name` = 'bx_albums' AND c.`name` = 'bx_albums'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_albums_min_image_width');

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_albums_min_image_height', '0', c.`id`, '_sys_option_image_min_height', 'digit', '', '', '', 4
FROM `sys_options_categories` c INNER JOIN `sys_options_types` t ON c.`type_id` = t.`id`
WHERE t.`name` = 'bx_albums' AND c.`name` = 'bx_albums'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_albums_min_image_height');

INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
SELECT 'bx_albums_files', 'before_file_add', h.`id` FROM `sys_alerts_handlers` h
WHERE h.`name` = 'bx_albums' AND NOT EXISTS (
    SELECT 1 FROM `sys_alerts` WHERE `unit` = 'bx_albums_files' AND `action` = 'before_file_add' AND `handler_id` = h.`id`
);
