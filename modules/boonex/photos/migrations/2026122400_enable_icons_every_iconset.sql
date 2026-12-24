-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'sys_site' AND `module` = 'bx_photos' AND `name` = 'photos-home' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_photos' AND `name` = 'photos-home' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_photos' AND `name` = 'create-photo' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_photos_view' AND `module` = 'bx_photos' AND `name` = 'edit-photo' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_photos_view' AND `module` = 'bx_photos' AND `name` = 'delete-photo' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_photos_view_actions' AND `module` = 'bx_photos' AND `name` = 'set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_photos_view_actions' AND `module` = 'bx_photos' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_photos_view_actions' AND `module` = 'bx_photos' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_photos_view_actions' AND `module` = 'bx_photos' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'image-plus' WHERE `set_name` = 'bx_photos_my' AND `module` = 'bx_photos' AND `name` = 'create-photo' AND `icon` = 'plus';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_photos' AND `name` = 'profile-stats-my-photos' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_photos' AND `name` = 'photos-administration' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'trigger_profile_view_submenu' AND `module` = 'bx_photos' AND `name` = 'photos-author' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'trigger_group_view_submenu' AND `module` = 'bx_photos' AND `name` = 'photos-context' AND `icon` = 'camera-retro';
UPDATE `sys_statistics` SET `icon` = 'camera' WHERE `name` = 'bx_photos' AND `icon` = 'camera-retro';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_photos_administration' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_photos_administration' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_photos_administration' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_photos_common' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_photos_common' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_photos_common' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';

-- 2026112195_lucide_icon_names, which the baseline folded, had the same condition on sites that ran it before.
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'bx_events_view_submenu' AND `name` = 'photos-context' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'bx_groups_view_submenu' AND `name` = 'photos-context' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'bx_organizations_view_submenu' AND `name` = 'photos-author' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'bx_persons_view_submenu' AND `name` = 'photos-author' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_photos_view' AND `name` = 'delete-photo' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_photos_view' AND `name` = 'edit-photo' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_photos_view_actions' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_photos_view_actions' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_photos_view_actions' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_photos_view_actions' AND `name` = 'set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `name` = 'photos-administration' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'sys_add_content_links' AND `name` = 'create-photo' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'sys_homepage' AND `name` = 'photos-home' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'sys_profile_stats' AND `name` = 'profile-stats-my-photos' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'sys_site' AND `name` = 'photos-home' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'trigger_group_view_submenu' AND `name` = 'photos-context' AND `icon` = 'camera-retro';
UPDATE `sys_menu_items` SET `icon` = 'camera' WHERE `set_name` = 'trigger_profile_view_submenu' AND `name` = 'photos-author' AND `icon` = 'camera-retro';
