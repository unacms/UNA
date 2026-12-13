-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Site menu (the visitors' header menu): Contact after About. sys_menu_items has no unique key on the name, so it is added
-- only where the menu has no Contact yet.
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_site_visitor', 'bx_contact', 'contact', '_bx_contact_menu_item_title_system_contact', '_bx_contact_menu_item_title_contact', 'page.php?i=contact', '', '', '', '', 2147483647, 1, 1, 3 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_site_visitor' AND `module` = 'bx_contact' AND `name` = 'contact');
