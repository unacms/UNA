-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `order`)
SELECT 'bx_organizations_view_actions_all', 'bx_organizations', 'profile-block', '_sys_block_profile', '_sys_block_profile', 'page.php?i=account-settings-info&block_profile={profile_id}#profile-blocks', '', '', 'ban', '', '', 0, 2147483646, '', 1, 0, 259
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name`='bx_organizations_view_actions_all' AND `name`='profile-block');
