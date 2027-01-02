-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

-- Offer a disabled option only to a menu that still has its Tags item.
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `visibility_custom`, `hidden_on`, `active`, `copyable`, `editable`, `order`)
SELECT t.`set_name`, t.`module`, 'labels', '_sys_form_labels', '_sys_form_labels', '', '', '', '', '', t.`visible_for_levels`, t.`visibility_custom`, t.`hidden_on`, 0, 0, 1,
    (SELECT IF(MAX(`order`=11)=1, MAX(`order`) + 1, 11) FROM `sys_menu_items` WHERE `set_name`='bx_organizations_snippet_meta')
FROM `sys_menu_items` AS t
WHERE t.`set_name`='bx_organizations_snippet_meta' AND t.`module`='bx_organizations' AND t.`name`='tags'
    AND (SELECT COUNT(*) FROM `sys_menu_items` WHERE `set_name`='bx_organizations_snippet_meta' AND `name` IN ('tags', 'labels'))=1;
