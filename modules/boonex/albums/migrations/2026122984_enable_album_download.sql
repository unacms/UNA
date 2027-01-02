-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_albums_archive_mb', '100', `c`.`id`, '_bx_albums_option_archive_mb', 'digit', '', '', '', 25
FROM `sys_options_categories` `c` INNER JOIN `sys_options_types` `t` ON `c`.`type_id` = `t`.`id`
WHERE `t`.`name` = 'bx_albums' AND `c`.`name` = 'bx_albums'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_albums_archive_mb');

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'bx_albums_view', 'bx_albums', 'download-photos', '_bx_albums_menu_item_download_photos', '_bx_albums_menu_item_download_photos', 'modules/?r=albums/download_photos/{content_id}', '', '', 'download', '', 2147483647, 1, 0, 15
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_albums_view' AND `name` = 'download-photos');

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `order`)
SELECT 'bx_albums_view_actions', 'bx_albums', 'download-photos', '_bx_albums_menu_item_download_photos', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 15
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_albums_view_actions' AND `name` = 'download-photos');
