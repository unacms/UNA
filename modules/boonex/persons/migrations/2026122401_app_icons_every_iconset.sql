-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_site' AND `module` = 'bx_persons' AND `name` = 'persons-home' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_persons' AND `name` = 'persons-home' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_add_profile_links' AND `module` = 'bx_persons' AND `name` = 'create-persons-profile' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round-plus' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-friend-add' AND `icon` = 'user-plus';
UPDATE `sys_menu_items` SET `icon` = 'award' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-set-acl-level' AND `icon` = 'certificate';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-actions-more' AND `icon` = 'cog';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'edit-persons-profile' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'badge' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'edit-persons-badge' AND `icon` = 'fa-certificate';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'delete-persons-profile' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'user-round-x' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'delete-persons-account' AND `icon` = 'user-times';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'bx_persons_view_submenu' AND `module` = 'bx_persons' AND `name` = 'view-persons-profile' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'info' WHERE `set_name` = 'bx_persons_view_submenu' AND `module` = 'bx_persons' AND `name` = 'persons-profile-info' AND `icon` = 'info-circle';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_persons_view_submenu' AND `module` = 'bx_persons' AND `name` = 'persons-profile-friends' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-friend-requests' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-manage-profiles' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-relations' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-related-me' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_followings' AND `module` = 'bx_persons' AND `name` = 'persons' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'funnel' WHERE `set_name` = 'bx_persons_menu_manage_tools' AND `module` = 'bx_persons' AND `name` = 'manage-cf' AND `icon` = 'filter';
UPDATE `sys_menu_items` SET `icon` = 'trash' WHERE `set_name` = 'bx_persons_menu_manage_tools' AND `module` = 'bx_persons' AND `name` = 'delete-with-content' AND `icon` = 'far trash-alt';
