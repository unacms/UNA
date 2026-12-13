-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Header menu per audience: Designer chooses the Standard header's main menu for visitors and for members (Main menu, Site menu or none).
-- Site menu is a new menu of a few links for visitors, with a list for a visitor's sidebar. As installed every header keeps Main menu.
SET @iCategoryId = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'templates' LIMIT 1);
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_header_menu_standard_visitor', '_adm_stg_cpt_option_sys_header_menu_standard_visitor', 'main', 'select', 'main,site,none', '', '', 19 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_header_menu_standard_visitor');
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_header_menu_standard_member', '_adm_stg_cpt_option_sys_header_menu_standard_member', 'main', 'select', 'main,site,none', '', '', 19 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_header_menu_standard_member');

INSERT IGNORE INTO `sys_menu_sets` (`set_name`, `module`, `title`, `deletable`) VALUES ('sys_site_visitor', 'system', '_sys_menu_set_title_site_visitor', 0);
INSERT IGNORE INTO `sys_objects_menu` (`object`, `title`, `title_public`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('sys_site_visitor', '_sys_menu_title_site_visitor', '', 'sys_site_visitor', 'system', 28, 0, 1, 'BxTemplMenuSite', ''),
('sys_site_visitor_in_panel', '_sys_menu_title_site_visitor_in_panel', '', 'sys_site_visitor', 'system', 31, 0, 1, 'BxTemplMenuSite', '');
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_site_visitor' WHERE `object` = 'sys_site_visitor' AND `info` = '';
UPDATE `sys_objects_menu` SET `cache` = 'per_acl' WHERE `object` = 'sys_site_visitor' AND `cache` = 'off';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_site_visitor_in_panel' WHERE `object` = 'sys_site_visitor_in_panel' AND `info` = '';

-- sys_menu_items has no unique key on the name, so each item is added only where the set has none of that name.
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_site_visitor', 'system', 'home', '_sys_menu_item_title_system_home', '_sys_menu_item_title_home', '', '', '', '', '', 2147483647, 1, 1, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_site_visitor' AND `name` = 'home');
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_site_visitor', 'system', 'about', '_sys_menu_item_title_system_about', '_sys_menu_item_title_about', 'page.php?i=about', '', '', '', '', 2147483647, 1, 1, 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_site_visitor' AND `name` = 'about');
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_site_visitor', 'system', 'more-auto', '_sys_menu_item_title_system_more_auto', '_sys_menu_item_title_more_auto', 'javascript:void(0)', '', '', 'ellipsis-vertical', '', 2147483647, 1, 0, 10010 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_site_visitor' AND `name` = 'more-auto');
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `hidden_on`, `copyable`, `primary`, `order`)
SELECT 'sys_site_visitor', 'system', 'login', '_sys_menu_item_title_system_login', '_sys_menu_item_title_login', 'page.php?i=login', '', '', 'log-in', '', 1, '6', 0, 0, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_site_visitor' AND `name` = 'login');
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `hidden_on`, `copyable`, `primary`, `order`)
SELECT 'sys_site_visitor', 'system', 'create-account', '_sys_menu_item_title_system_join', '_sys_menu_item_title_join', 'page.php?i=create-account', '', '', 'user-round-plus', '', 1, '6', 0, 1, 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_site_visitor' AND `name` = 'create-account');
UPDATE `sys_menu_items` SET `hidden_on` = '1' WHERE `set_name` = 'sys_site_visitor' AND `name` = 'home' AND `hidden_on` = '';

-- The sidebar of the Application layout for a visitor: Site menu as a list.
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_site_panel', 'system', 'site-menu', '_sys_menu_item_title_system_site_menu', '', '', '', '', '', 'sys_site_visitor_in_panel', 1, 1, 0, 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_site_panel' AND `name` = 'site-menu');
