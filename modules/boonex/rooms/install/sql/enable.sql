-- Never restore a live directory after a disable and re-enable.
DELETE FROM `bx_rooms_listings`;
SET @sName = 'bx_rooms';
SET @iOrder = (SELECT COALESCE(MAX(`order`), 0) + 1 FROM `sys_options_types` WHERE `group` = 'modules');
INSERT INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`) SELECT 'modules', @sName, '_bx_rooms', 'bx_rooms@modules/boonex/rooms/|std-icon.svg', @iOrder FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_options_types` WHERE `name` = @sName);
SET @iType = (SELECT `id` FROM `sys_options_types` WHERE `name` = @sName);
INSERT INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) SELECT @iType, 'bx_rooms_general', '_bx_rooms_general', 0, 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_options_categories` WHERE `name` = 'bx_rooms_general');
SET @iCategory = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_rooms_general');
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `order`) SELECT @iCategory, 'bx_rooms_limit', '_bx_rooms_limit', '24', 'digit', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_rooms_limit');
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `order`) SELECT @iCategory, 'bx_rooms_home_limit', '_bx_rooms_home_limit', '5', 'digit', 2 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_rooms_home_limit');

INSERT INTO `sys_objects_page` (`object`, `uri`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`) SELECT 'bx_rooms_home', 'rooms', '_bx_rooms', '_bx_rooms', @sName, 5, 2147483646, 1, 'page.php?i=rooms', 'noindex', 0, 0, 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object` = 'bx_rooms_home');

SET @iOrder = (SELECT COALESCE(MAX(`order`), 0) + 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_home' AND `cell_id` = 1);
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) SELECT 'bx_rooms_home', 1, @sName, '_bx_rooms', '_bx_rooms', 13, 2147483646, 'service', 'a:2:{s:6:"module";s:8:"bx_rooms";s:6:"method";s:9:"directory";}', 0, 0, 1, 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_rooms_home' AND `module` = @sName);
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) SELECT 'sys_home', 1, @sName, '_bx_rooms', '_bx_rooms', 13, 2147483646, 'service', 'a:2:{s:6:"module";s:8:"bx_rooms";s:6:"method";s:6:"recent";}', 0, 0, 1, @iOrder FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_home' AND `module` = @sName);

SET @iOrder = (SELECT COALESCE(MAX(`order`), 0) + 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_site' AND `order` < 9999);
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `icon`, `visible_for_levels`, `active`, `copyable`, `order`) SELECT 'sys_site', @sName, 'rooms', '_bx_rooms', '_bx_rooms', 'page.php?i=rooms', 'video', 2147483646, 1, 1, @iOrder FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_site' AND `module` = @sName AND `name` = 'rooms');
