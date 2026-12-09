-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- The footer's Edit mode switch: a pencil that opens "Edit mode: on" and "Edit mode: off", as the Sounds item does.
-- Only an operator sees it, while the "Edit text in place on pages" setting is on (BxBaseMenuFooter::_isVisible).
-- It takes the place of Accessibility, which moves one on, as on a new site (Sounds 8, Edit mode 9, Accessibility 10).
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_footer', 'system', 'edit_mode', '_sys_page_inplace_edit_mode', '', 'javascript:void(0);', 'bx_menu_popup_inline(''#bx-menu-footer-inplace-edit'', this, {pointer: {flip: true}});', '', 'pencil', '', 2147483647, 1, 0,
    IFNULL((SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_footer' AND `name` = 'accessibility'), (SELECT IFNULL(MAX(`order`), 0) + 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_footer' AND `name` <> 'powered_by'))
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_footer' AND `name` = 'edit_mode');

UPDATE `sys_menu_items` AS `a`
JOIN `sys_menu_items` AS `e` ON `e`.`set_name` = 'sys_footer' AND `e`.`name` = 'edit_mode'
SET `a`.`order` = `e`.`order` + 1
WHERE `a`.`set_name` = 'sys_footer' AND `a`.`name` = 'accessibility' AND `a`.`order` <= `e`.`order`;
