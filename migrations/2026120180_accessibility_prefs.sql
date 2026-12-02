-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Accessibility: Increase contrast and Reduce motion for this browser, in the footer's tools and in "Your account".
-- sys_menu_items has no unique key on the name, so each row is added only while it is missing.

-- the footer item goes after the existing ones, whatever order the site has given them, but before Powered by (it is always last)
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_footer', 'system', 'accessibility', '_sys_menu_item_title_system_accessibility', '', 'javascript:void(0);', 'bx_menu_popup_inline(''#bx-menu-footer-accessibility'', this, {pointer: {flip: true}});', '', 'circle-person-arms-spread', '', 2147483647, 1, 1, (SELECT IFNULL(MAX(`order`), 0) + 1 FROM (SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_footer' AND `name` <> 'powered_by') AS `last`)
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'accessibility') AS `existing`);

-- "Your account" on the dashboard: after the site's own preferences
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_account_preferences', 'system', 'accessibility', '_sys_menu_item_title_system_accessibility', '_sys_menu_item_title_accessibility', 'javascript:void(0);', 'bx_menu_popup_inline(''#bx-menu-account-preferences-accessibility'', this, {pointer: {flip: true}});', '', 'circle-person-arms-spread', '', '', 2147483646, 1, 0, (SELECT IFNULL(MAX(`order`), 0) + 1 FROM (SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_account_preferences') AS `last`)
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_account_preferences' AND `module` = 'system' AND `name` = 'accessibility') AS `existing`);
