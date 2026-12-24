-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_site' AND `module` = 'bx_posts' AND `name` = 'posts-home' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_posts' AND `name` = 'posts-home' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_posts' AND `name` = 'create-post' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_posts' AND `name` = 'create-post' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'circle' WHERE `set_name` = 'bx_posts_entry_attachments' AND `module` = 'bx_posts' AND `name` = 'video_record_video' AND `icon` = 'fas circle';
UPDATE `sys_menu_items` SET `icon` = 'eighth-notes' WHERE `set_name` = 'bx_posts_entry_attachments' AND `module` = 'bx_posts' AND `name` = 'sound_simple' AND `icon` = 'music';
UPDATE `sys_menu_items` SET `icon` = 'eighth-notes' WHERE `set_name` = 'bx_posts_entry_attachments' AND `module` = 'bx_posts' AND `name` = 'sound_html5' AND `icon` = 'music';
UPDATE `sys_menu_items` SET `icon` = 'square-check' WHERE `set_name` = 'bx_posts_entry_attachments' AND `module` = 'bx_posts' AND `name` = 'poll' AND `icon` = 'tasks';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_posts_view' AND `module` = 'bx_posts' AND `name` = 'edit-post' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_posts_view' AND `module` = 'bx_posts' AND `name` = 'delete-post' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_posts_view_actions' AND `module` = 'bx_posts' AND `name` = 'set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_posts_view_actions' AND `module` = 'bx_posts' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_posts_view_actions' AND `module` = 'bx_posts' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_posts_view_actions' AND `module` = 'bx_posts' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'file-pen' WHERE `set_name` = 'bx_posts_my' AND `module` = 'bx_posts' AND `name` = 'create-post' AND `icon` = 'plus';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_posts' AND `name` = 'profile-stats-my-posts' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_posts' AND `name` = 'posts-administration' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'trigger_profile_view_submenu' AND `module` = 'bx_posts' AND `name` = 'posts-author' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'trigger_group_view_submenu' AND `module` = 'bx_posts' AND `name` = 'posts-context' AND `icon` = 'file-alt';
UPDATE `sys_statistics` SET `icon` = 'file-text' WHERE `name` = 'bx_posts' AND `icon` = 'file-alt';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_posts_administration' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_posts_administration' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_posts_administration' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_posts_common' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_posts_common' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_posts_common' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';

-- 2026112195_lucide_icon_names, which the baseline folded, had the same condition on sites that ran it before.
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'bx_events_view_submenu' AND `name` = 'posts-context' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'bx_groups_view_submenu' AND `name` = 'posts-context' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'bx_organizations_view_submenu' AND `name` = 'posts-author' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'bx_persons_view_submenu' AND `name` = 'posts-author' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'square-check' WHERE `set_name` = 'bx_posts_entry_attachments' AND `name` = 'poll' AND `icon` = 'tasks';
UPDATE `sys_menu_items` SET `icon` = 'eighth-notes' WHERE `set_name` = 'bx_posts_entry_attachments' AND `name` = 'sound_html5' AND `icon` = 'music';
UPDATE `sys_menu_items` SET `icon` = 'eighth-notes' WHERE `set_name` = 'bx_posts_entry_attachments' AND `name` = 'sound_simple' AND `icon` = 'music';
UPDATE `sys_menu_items` SET `icon` = 'circle' WHERE `set_name` = 'bx_posts_entry_attachments' AND `name` = 'video_record_video' AND `icon` = 'fas circle';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_posts_view' AND `name` = 'delete-post' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_posts_view' AND `name` = 'edit-post' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_posts_view_actions' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_posts_view_actions' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_posts_view_actions' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_posts_view_actions' AND `name` = 'set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `name` = 'posts-administration' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_add_content_links' AND `name` = 'create-post' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_create_post' AND `name` = 'create-post' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_homepage' AND `name` = 'posts-home' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_profile_stats' AND `name` = 'profile-stats-my-posts' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'sys_site' AND `name` = 'posts-home' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'trigger_group_view_submenu' AND `name` = 'posts-context' AND `icon` = 'file-alt';
UPDATE `sys_menu_items` SET `icon` = 'file-text' WHERE `set_name` = 'trigger_profile_view_submenu' AND `name` = 'posts-author' AND `icon` = 'file-alt';

-- 2026122100_enable_post_tab renamed it again.
UPDATE `sys_menu_items` SET `icon` = 'file-pen'
WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_posts' AND `name` = 'create-post' AND `icon` = 'file-text';
