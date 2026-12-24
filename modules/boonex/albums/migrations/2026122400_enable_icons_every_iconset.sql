-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_site' AND `module` = 'bx_albums' AND `name` = 'albums-home' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_albums' AND `name` = 'albums-home' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_albums' AND `name` = 'create-album' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_albums_view' AND `module` = 'bx_albums' AND `name` = 'edit-album' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_albums_view' AND `module` = 'bx_albums' AND `name` = 'delete-album' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_albums_view_actions' AND `module` = 'bx_albums' AND `name` = 'set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_albums_view_actions' AND `module` = 'bx_albums' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_albums_view_actions' AND `module` = 'bx_albums' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_albums_view_actions' AND `module` = 'bx_albums' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_albums_view_media' AND `module` = 'bx_albums' AND `name` = 'edit-album' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_albums_view_media' AND `module` = 'bx_albums' AND `name` = 'edit-image' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_albums_view_media' AND `module` = 'bx_albums' AND `name` = 'delete-image' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'repeat' WHERE `set_name` = 'bx_albums_view_media' AND `module` = 'bx_albums' AND `name` = 'move-image' AND `icon` = 'exchange-alt';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_albums_view_actions_media' AND `module` = 'bx_albums' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_albums_view_actions_media_unit' AND `module` = 'bx_albums' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'layers-plus' WHERE `set_name` = 'bx_albums_my' AND `module` = 'bx_albums' AND `name` = 'create-album' AND `icon` = 'plus';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_albums' AND `name` = 'profile-stats-my-albums' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_albums' AND `name` = 'albums-administration' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'trigger_profile_view_submenu' AND `module` = 'bx_albums' AND `name` = 'albums-author' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'trigger_group_view_submenu' AND `module` = 'bx_albums' AND `name` = 'albums-context' AND `icon` = 'far image';
UPDATE `sys_statistics` SET `icon` = 'image' WHERE `name` = 'bx_albums' AND `icon` = 'far image';
UPDATE `sys_statistics` SET `icon` = 'image' WHERE `name` = 'bx_albums_media' AND `icon` = 'far image';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_albums_administration' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_albums_administration' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_albums_administration' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_albums_common' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_albums_common' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_albums_common' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';

-- 2026112195_lucide_icon_names, which the baseline folded, had the same condition on sites that ran it before.
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_albums_view' AND `name` = 'delete-album' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_albums_view' AND `name` = 'edit-album' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_albums_view_actions' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_albums_view_actions' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_albums_view_actions' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_albums_view_actions' AND `name` = 'set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_albums_view_actions_media' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_albums_view_actions_media_unit' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_albums_view_media' AND `name` = 'delete-image' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_albums_view_media' AND `name` = 'edit-album' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_albums_view_media' AND `name` = 'edit-image' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'repeat' WHERE `set_name` = 'bx_albums_view_media' AND `name` = 'move-image' AND `icon` = 'exchange-alt';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'bx_events_view_submenu' AND `name` = 'albums-context' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'bx_groups_view_submenu' AND `name` = 'albums-context' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'bx_organizations_view_submenu' AND `name` = 'albums-author' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'bx_persons_view_submenu' AND `name` = 'albums-author' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `name` = 'albums-administration' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_add_content_links' AND `name` = 'create-album' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_homepage' AND `name` = 'albums-home' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_profile_stats' AND `name` = 'profile-stats-my-albums' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_site' AND `name` = 'albums-home' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'trigger_group_view_submenu' AND `name` = 'albums-context' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'trigger_profile_view_submenu' AND `name` = 'albums-author' AND `icon` = 'far image';
