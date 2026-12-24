-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_site' AND `module` = 'bx_posts' AND `name` = 'posts-home' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_posts' AND `name` = 'posts-home' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_posts' AND `name` = 'create-post' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_posts' AND `name` = 'create-post' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'circle' WHERE `set_name` = 'bx_posts_entry_attachments' AND `module` = 'bx_posts' AND `name` = 'video_record_video' AND `icon` = 'fas circle';
UPDATE `sys_menu_items` SET `icon` = 'eighth-notes' WHERE `set_name` = 'bx_posts_entry_attachments' AND `module` = 'bx_posts' AND `name` = 'sound_html5' AND `icon` = 'music';
UPDATE `sys_menu_items` SET `icon` = 'square-check' WHERE `set_name` = 'bx_posts_entry_attachments' AND `module` = 'bx_posts' AND `name` = 'poll' AND `icon` = 'tasks';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_posts_view' AND `module` = 'bx_posts' AND `name` = 'edit-post' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_posts_view' AND `module` = 'bx_posts' AND `name` = 'delete-post' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'file-pen' WHERE `set_name` = 'bx_posts_my' AND `module` = 'bx_posts' AND `name` = 'create-post' AND `icon` = 'plus';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_posts' AND `name` = 'profile-stats-my-posts' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_posts' AND `name` = 'posts-administration' AND `icon` = 'file-alt';
