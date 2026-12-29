-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `order`)
SELECT 'bx_persons_view_actions_all', 'bx_persons', 'manage-persons-profile', '_bx_persons_menu_item_title_manage_profile', '_bx_persons_menu_item_title_manage_profile', 'page.php?i=persons-administration&filter=profile:{profile_id}', '', '', 'user-round-cog', '', '', 0, 192, '', 1, 0, 55
WHERE NOT EXISTS (
    SELECT 1 FROM `sys_menu_items`
    WHERE `set_name`='bx_persons_view_actions_all' AND `name`='manage-persons-profile'
);
