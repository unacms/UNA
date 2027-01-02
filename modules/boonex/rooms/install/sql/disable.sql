SET @sName = 'bx_rooms';
DELETE FROM `sys_pages_blocks` WHERE `module` = @sName;
DELETE FROM `sys_objects_page` WHERE `module` = @sName;
DELETE FROM `sys_menu_items` WHERE `module` = @sName;
DELETE FROM `sys_options` WHERE `name` IN ('bx_rooms_limit', 'bx_rooms_home_limit');
DELETE FROM `sys_options_categories` WHERE `name` = 'bx_rooms_general';
DELETE FROM `sys_options_types` WHERE `name` = @sName;
