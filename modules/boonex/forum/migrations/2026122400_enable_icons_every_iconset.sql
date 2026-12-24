-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_site' AND `module` = 'bx_forum' AND `name` = 'discussions-home' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_forum' AND `name` = 'discussions-home' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_forum' AND `name` = 'create-discussion' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_forum' AND `name` = 'create-discussion' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'circle' WHERE `set_name` = 'bx_forum_entry_attachments' AND `module` = 'bx_forum' AND `name` = 'video_record_video' AND `icon` = 'fas circle';
UPDATE `sys_menu_items` SET `icon` = 'square-check' WHERE `set_name` = 'bx_forum_entry_attachments' AND `module` = 'bx_forum' AND `name` = 'poll' AND `icon` = 'tasks';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_forum_view' AND `module` = 'bx_forum' AND `name` = 'resolve-discussion' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_forum_view' AND `module` = 'bx_forum' AND `name` = 'stick-discussion' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'circle-stop' WHERE `set_name` = 'bx_forum_view' AND `module` = 'bx_forum' AND `name` = 'hide-discussion' AND `icon` = 'stop-circle';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_forum_view' AND `module` = 'bx_forum' AND `name` = 'more' AND `icon` = 'cog';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_forum_view_more' AND `module` = 'bx_forum' AND `name` = 'unresolve-discussion' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_forum_view_more' AND `module` = 'bx_forum' AND `name` = 'unstick-discussion' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'lock-open' WHERE `set_name` = 'bx_forum_view_more' AND `module` = 'bx_forum' AND `name` = 'unlock-discussion' AND `icon` = 'unlock';
UPDATE `sys_menu_items` SET `icon` = 'circle-play' WHERE `set_name` = 'bx_forum_view_more' AND `module` = 'bx_forum' AND `name` = 'unhide-discussion' AND `icon` = 'play-circle';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_forum_view_more' AND `module` = 'bx_forum' AND `name` = 'edit-discussion' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_forum_view_more' AND `module` = 'bx_forum' AND `name` = 'delete-discussion' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_forum_view_actions' AND `module` = 'bx_forum' AND `name` = 'set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_forum_view_actions' AND `module` = 'bx_forum' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_forum_view_actions' AND `module` = 'bx_forum' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_forum_view_actions' AND `module` = 'bx_forum' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'message-square-plus' WHERE `set_name` = 'bx_forum_my' AND `module` = 'bx_forum' AND `name` = 'create-discussion' AND `icon` = 'plus';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_forum_snippet_meta_main' AND `module` = 'bx_forum' AND `name` = 'comments' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_forum_snippet_meta_main' AND `module` = 'bx_forum' AND `name` = 'sticked' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_forum' AND `name` = 'profile-stats-my-forum' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_forum' AND `name` = 'discussions-administration' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'trigger_profile_view_submenu' AND `module` = 'bx_forum' AND `name` = 'discussions-author' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'trigger_group_view_submenu' AND `module` = 'bx_forum' AND `name` = 'discussions-context' AND `icon` = 'far comments';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_forum_administration' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_forum_administration' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_forum_administration' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_forum_common' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_forum_common' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'settings' WHERE `object` = 'bx_forum_common' AND `type` = 'single' AND `name` = 'settings' AND `icon` = 'cog';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_forum_categories' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_statistics` SET `icon` = 'messages-square' WHERE `name` = 'bx_forum' AND `icon` = 'far comments';

-- 2026112195_lucide_icon_names, which the baseline folded, had the same condition on sites that ran it before.
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_events_view_submenu' AND `name` = 'discussions-context' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'square-check' WHERE `set_name` = 'bx_forum_entry_attachments' AND `name` = 'poll' AND `icon` = 'tasks';
UPDATE `sys_menu_items` SET `icon` = 'circle' WHERE `set_name` = 'bx_forum_entry_attachments' AND `name` = 'video_record_video' AND `icon` = 'fas circle';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_forum_snippet_meta_main' AND `name` = 'comments' AND `icon` = 'comments';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_forum_snippet_meta_main' AND `name` = 'sticked' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'circle-stop' WHERE `set_name` = 'bx_forum_view' AND `name` = 'hide-discussion' AND `icon` = 'stop-circle';
UPDATE `sys_menu_items` SET `icon` = 'settings' WHERE `set_name` = 'bx_forum_view' AND `name` = 'more' AND `icon` = 'cog';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_forum_view' AND `name` = 'resolve-discussion' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_forum_view' AND `name` = 'stick-discussion' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_forum_view_actions' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_forum_view_actions' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_forum_view_actions' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_forum_view_actions' AND `name` = 'set-badges' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_forum_view_more' AND `name` = 'delete-discussion' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_forum_view_more' AND `name` = 'edit-discussion' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'circle-play' WHERE `set_name` = 'bx_forum_view_more' AND `name` = 'unhide-discussion' AND `icon` = 'play-circle';
UPDATE `sys_menu_items` SET `icon` = 'lock-open' WHERE `set_name` = 'bx_forum_view_more' AND `name` = 'unlock-discussion' AND `icon` = 'unlock';
UPDATE `sys_menu_items` SET `icon` = 'circle-check' WHERE `set_name` = 'bx_forum_view_more' AND `name` = 'unresolve-discussion' AND `icon` = 'check-circle';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_forum_view_more' AND `name` = 'unstick-discussion' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_groups_view_submenu' AND `name` = 'discussions-context' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_organizations_view_submenu' AND `name` = 'discussions-author' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_persons_view_submenu' AND `name` = 'discussions-author' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `name` = 'discussions-administration' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_add_content_links' AND `name` = 'create-discussion' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_create_post' AND `name` = 'create-discussion' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_homepage' AND `name` = 'discussions-home' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_profile_stats' AND `name` = 'profile-stats-my-forum' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_site' AND `name` = 'discussions-home' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'trigger_group_view_submenu' AND `name` = 'discussions-context' AND `icon` = 'far comments';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'trigger_profile_view_submenu' AND `name` = 'discussions-author' AND `icon` = 'far comments';
