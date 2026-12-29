-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `hidden_on_cxt`, `active`, `copyable`, `editable`, `order`)
SELECT 'bx_persons_snippet_meta', 'bx_persons', 'edit-persons-profile', '_bx_persons_menu_item_title_system_edit_profile', '_Edit', 'page.php?i=edit-persons-profile&id={content_id}', '', '', 'pencil-line', '', 2147483647, 'recom_friends,recom_subscriptions', 1, 0, 1, 56
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name`='bx_persons_snippet_meta' AND `module`='bx_persons' AND `name`='edit-persons-profile');

INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `hidden_on_cxt`, `active`, `copyable`, `editable`, `order`)
SELECT 'bx_persons_snippet_meta', 'bx_persons', 'persons-profile-friends', '_bx_persons_menu_item_title_system_view_profile_friends', '_bx_persons_menu_item_title_view_profile_friends', 'page.php?i=persons-profile-friends&profile_id={profile_id}', '', '', 'users-round', '', 2147483647, 'recom_friends,recom_subscriptions', 1, 0, 1, 57
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name`='bx_persons_snippet_meta' AND `module`='bx_persons' AND `name`='persons-profile-friends');
