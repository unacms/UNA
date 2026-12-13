-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Visitor toolbar: Designer chooses a visitor's header toolbar per layout, the members' Toolbar or Visitor toolbar, a menu of
-- its own (Search, Sign in and Sign up). A site installed before keeps Toolbar for visitors too.
SET @iCategoryId = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'templates' LIMIT 1);
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_header_toolbar_standard_visitor', '_adm_stg_cpt_option_sys_header_toolbar_standard_visitor', 'member', 'select', 'member,visitor', '', '', 19 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_header_toolbar_standard_visitor');
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_header_toolbar_application_visitor', '_adm_stg_cpt_option_sys_header_toolbar_application_visitor', 'member', 'select', 'member,visitor', '', '', 19 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_header_toolbar_application_visitor');

INSERT IGNORE INTO `sys_menu_sets` (`set_name`, `module`, `title`, `deletable`) VALUES ('sys_toolbar_visitor', 'system', '_sys_menu_set_title_toolbar_visitor', 0);
INSERT IGNORE INTO `sys_objects_menu` (`object`, `title`, `title_public`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('sys_toolbar_visitor', '_sys_menu_title_toolbar_visitor', '', 'sys_toolbar_visitor', 'system', 34, 0, 1, 'BxTemplMenuToolbar', '');
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_toolbar_visitor' WHERE `object` = 'sys_toolbar_visitor' AND `info` = '';
UPDATE `sys_objects_menu` SET `cache` = 'per_acl' WHERE `object` = 'sys_toolbar_visitor' AND `cache` = 'off';
UPDATE `sys_objects_menu` SET `button_shape` = 'capsule' WHERE `object` = 'sys_toolbar_visitor' AND `button_shape` = '';

-- sys_menu_items has no unique key on the name, so each item is added only where the set has none of that name.
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `hidden_on_pt`, `active`, `copyable`, `primary`, `order`)
SELECT 'sys_toolbar_visitor', 'system', 'search', '_sys_menu_item_title_system_search', '', 'javascript:void(0);', 'bx_menu_slide_inline(''#bx-sliding-menu-search'', this, ''site'');', '', 'search', '', '', 0, 2147483647, 0, 1, 1, 0, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_toolbar_visitor' AND `name` = 'search');
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `hidden_on_pt`, `active`, `copyable`, `primary`, `order`)
SELECT 'sys_toolbar_visitor', 'system', 'login', '_sys_menu_item_title_system_login', '_sys_menu_item_title_login', 'page.php?i=login', '', '', '', '', '', 0, 1, 0, 1, 0, 0, 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_toolbar_visitor' AND `name` = 'login');
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `hidden_on_pt`, `active`, `copyable`, `primary`, `order`)
SELECT 'sys_toolbar_visitor', 'system', 'create-account', '_sys_menu_item_title_system_join', '_sys_menu_item_title_join', 'page.php?i=create-account', '', '', '', '', '', 0, 1, 0, 1, 0, 1, 3 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_toolbar_visitor' AND `name` = 'create-account');
