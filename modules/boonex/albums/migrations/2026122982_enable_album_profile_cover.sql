-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'bx_albums_view_media', 'bx_albums', 'set-profile-cover', '_bx_albums_menu_item_title_set_profile_cover', '_bx_albums_menu_item_title_set_profile_cover', '{cover_link}', '', '', 'image', '', 2147483647, 1, 0, 60
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_albums_view_media' AND `name` = 'set-profile-cover');

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'bx_albums_view_actions_media', 'bx_albums', 'set-profile-cover', '_bx_albums_menu_item_title_set_profile_cover', '', '', '', '', '', '', '', 0, 2147483647, 1, 0, 60
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_albums_view_actions_media' AND `name` = 'set-profile-cover');

INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
SELECT 'system', 'cover_crop_source', `h`.`id` FROM `sys_alerts_handlers` AS `h`
WHERE `h`.`name` = 'bx_albums'
AND NOT EXISTS (SELECT 1 FROM `sys_alerts` WHERE `unit` = 'system' AND `action` = 'cover_crop_source' AND `handler_id` = `h`.`id`);
