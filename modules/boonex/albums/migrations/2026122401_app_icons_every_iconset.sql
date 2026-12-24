-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_site' AND `module` = 'bx_albums' AND `name` = 'albums-home' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_albums' AND `name` = 'create-album' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_albums_view' AND `module` = 'bx_albums' AND `name` = 'edit-album' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_albums_view' AND `module` = 'bx_albums' AND `name` = 'delete-album' AND `icon` = 'remove';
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
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_albums' AND `name` = 'albums-home' AND `icon` = 'far image';
