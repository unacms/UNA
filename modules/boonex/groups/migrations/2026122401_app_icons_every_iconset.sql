-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_site' AND `module` = 'bx_groups' AND `name` = 'groups-home' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_groups' AND `name` = 'groups-home' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_groups' AND `name` = 'create-group-profile' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'log-in' WHERE `set_name` = 'bx_groups_view_actions' AND `module` = 'bx_groups' AND `name` = 'join-group-profile' AND `icon` = 'sign-in-alt';
UPDATE `sys_menu_items` SET `icon` = 'log-in' WHERE `set_name` = 'bx_groups_view_actions' AND `module` = 'bx_groups' AND `name` = 'profile-fan-add' AND `icon` = 'sign-in-alt';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_groups_view_actions' AND `module` = 'bx_groups' AND `name` = 'profile-set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_groups_view_actions' AND `module` = 'bx_groups' AND `name` = 'profile-actions-more' AND `icon` = 'cog';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_groups_view_actions_more' AND `module` = 'bx_groups' AND `name` = 'edit-group-profile' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_groups_view_actions_more' AND `module` = 'bx_groups' AND `name` = 'invite-to-group' AND `icon` = 'user-friends';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_groups_view_actions_more' AND `module` = 'bx_groups' AND `name` = 'delete-group-profile' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'user-round-plus' WHERE `set_name` = 'bx_groups_my' AND `module` = 'bx_groups' AND `name` = 'create-group-profile' AND `icon` = 'plus';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_groups_view_submenu' AND `module` = 'bx_groups' AND `name` = 'view-group-profile' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round col-blue3' WHERE `set_name` = 'bx_groups_view_submenu' AND `module` = 'bx_groups' AND `name` = 'group-fans' AND `icon` = 'users col-blue3';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_groups' AND `name` = 'profile-stats-my-groups' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_followings' AND `module` = 'bx_groups' AND `name` = 'groups' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'trash' WHERE `set_name` = 'bx_groups_menu_manage_tools' AND `module` = 'bx_groups' AND `name` = 'delete' AND `icon` = 'far trash-alt';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_groups' AND `name` = 'groups-administration' AND `icon` = 'users';
