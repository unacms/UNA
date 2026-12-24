-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_videos_view' AND `module` = 'bx_videos' AND `name` = 'edit-video' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_videos_view' AND `module` = 'bx_videos' AND `name` = 'delete-video' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'clapperboard' WHERE `set_name` = 'bx_videos_my' AND `module` = 'bx_videos' AND `name` = 'create-video' AND `icon` = 'plus';
