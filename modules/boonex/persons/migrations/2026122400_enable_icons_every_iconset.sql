-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_site' AND `module` = 'bx_persons' AND `name` = 'persons-home' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_persons' AND `name` = 'persons-home' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_add_profile_links' AND `module` = 'bx_persons' AND `name` = 'create-persons-profile' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round-plus' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-friend-add' AND `icon` = 'user-plus';
UPDATE `sys_menu_items` SET `icon` = 'user-round-x' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-friend-remove' AND `icon` = 'user-times';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-relation-add' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-relation-remove' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'award' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-set-acl-level' AND `icon` = 'certificate';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_persons_view_actions' AND `module` = 'bx_persons' AND `name` = 'profile-actions-more' AND `icon` = 'cog';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'edit-persons-profile' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'badge' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'edit-persons-badge' AND `icon` = 'fa-certificate';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'delete-persons-profile' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'user-round-x' WHERE `set_name` = 'bx_persons_view_actions_more' AND `module` = 'bx_persons' AND `name` = 'delete-persons-account' AND `icon` = 'user-times';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_persons_view_actions_all' AND `module` = 'bx_persons' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'bx_persons_view_submenu' AND `module` = 'bx_persons' AND `name` = 'view-persons-profile' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'info' WHERE `set_name` = 'bx_persons_view_submenu' AND `module` = 'bx_persons' AND `name` = 'persons-profile-info' AND `icon` = 'info-circle';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_persons_view_submenu' AND `module` = 'bx_persons' AND `name` = 'persons-profile-friends' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'bx_persons_view_submenu' AND `module` = 'bx_persons' AND `name` = 'persons-profile-relations' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_persons_view_submenu' AND `module` = 'bx_persons' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'bx_persons' AND `name` = 'notifications-friend-requests' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'bx_persons' AND `name` = 'notifications-relation-requests' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-friend-requests' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-manage-profiles' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-relations' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_persons' AND `name` = 'profile-stats-related-me' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_followings' AND `module` = 'bx_persons' AND `name` = 'persons' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'funnel' WHERE `set_name` = 'bx_persons_menu_manage_tools' AND `module` = 'bx_persons' AND `name` = 'manage-cf' AND `icon` = 'filter';
UPDATE `sys_menu_items` SET `icon` = 'trash' WHERE `set_name` = 'bx_persons_menu_manage_tools' AND `module` = 'bx_persons' AND `name` = 'delete-with-content' AND `icon` = 'far trash-alt';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_persons' AND `name` = 'persons-administration' AND `icon` = 'user';
UPDATE `sys_statistics` SET `icon` = 'user-round' WHERE `name` = 'bx_persons' AND `icon` = 'user';
UPDATE `sys_grid_actions` SET `icon` = 'award' WHERE `object` = 'bx_persons_administration' AND `type` = 'single' AND `name` = 'set_acl_level' AND `icon` = 'certificate';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_persons_administration' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';
UPDATE `sys_grid_actions` SET `icon` = 'search-check' WHERE `object` = 'bx_persons_administration' AND `type` = 'single' AND `name` = 'audit_profile' AND `icon` = 'search-location';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_persons_common' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';

-- 2026112195_lucide_icon_names, which the baseline folded, had the same condition on sites that ran it before.
UPDATE `sys_menu_items` SET `icon` = 'trash' WHERE `set_name` = 'bx_persons_menu_manage_tools' AND `name` = 'delete-with-content' AND `icon` = 'far trash-alt';
UPDATE `sys_menu_items` SET `icon` = 'funnel' WHERE `set_name` = 'bx_persons_menu_manage_tools' AND `name` = 'manage-cf' AND `icon` = 'filter';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_persons_view_actions' AND `name` = 'profile-actions-more' AND `icon` = 'cog';
UPDATE `sys_menu_items` SET `icon` = 'user-round-plus' WHERE `set_name` = 'bx_persons_view_actions' AND `name` = 'profile-friend-add' AND `icon` = 'user-plus';
UPDATE `sys_menu_items` SET `icon` = 'user-round-x' WHERE `set_name` = 'bx_persons_view_actions' AND `name` = 'profile-friend-remove' AND `icon` = 'user-times';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'bx_persons_view_actions' AND `name` = 'profile-relation-add' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'bx_persons_view_actions' AND `name` = 'profile-relation-remove' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'award' WHERE `set_name` = 'bx_persons_view_actions' AND `name` = 'profile-set-acl-level' AND `icon` = 'certificate';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_persons_view_actions' AND `name` = 'profile-set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_persons_view_actions_all' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_persons_view_actions_more' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'user-round-x' WHERE `set_name` = 'bx_persons_view_actions_more' AND `name` = 'delete-persons-account' AND `icon` = 'user-times';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_persons_view_actions_more' AND `name` = 'delete-persons-profile' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'badge' WHERE `set_name` = 'bx_persons_view_actions_more' AND `name` = 'edit-persons-badge' AND `icon` = 'fa-certificate';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_persons_view_actions_more' AND `name` = 'edit-persons-profile' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_persons_view_actions_more' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_persons_view_submenu' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'bx_persons_view_submenu' AND `name` = 'persons-profile-friends' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'info' WHERE `set_name` = 'bx_persons_view_submenu' AND `name` = 'persons-profile-info' AND `icon` = 'info-circle';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'bx_persons_view_submenu' AND `name` = 'persons-profile-relations' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'bx_persons_view_submenu' AND `name` = 'view-persons-profile' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `name` = 'persons-administration' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_account_notifications' AND `name` = 'notifications-friend-requests' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'sys_account_notifications' AND `name` = 'notifications-relation-requests' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_add_profile_links' AND `name` = 'create-persons-profile' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_homepage' AND `name` = 'persons-home' AND `icon` = 'user';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_followings' AND `name` = 'persons' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_memberships' AND `name` = 'persons' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_stats' AND `name` = 'profile-stats-friend-requests' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'users-round' WHERE `set_name` = 'sys_profile_stats' AND `name` = 'profile-stats-manage-profiles' AND `icon` = 'users';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'sys_profile_stats' AND `name` = 'profile-stats-related-me' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'refresh-ccw' WHERE `set_name` = 'sys_profile_stats' AND `name` = 'profile-stats-relations' AND `icon` = 'sync';
UPDATE `sys_menu_items` SET `icon` = 'user-round' WHERE `set_name` = 'sys_site' AND `name` = 'persons-home' AND `icon` = 'user';
