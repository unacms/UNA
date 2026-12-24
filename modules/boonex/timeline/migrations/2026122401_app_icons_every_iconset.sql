-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'mail' WHERE `set_name` = 'bx_timeline_menu_item_share' AND `module` = 'bx_timeline' AND `name` = 'item-send' AND `icon` = 'envelope';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-edit' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-delete' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'message-circle' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-comment' AND `icon` = 'comment';
UPDATE `sys_menu_items` SET `icon` = 'share-2' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-share' AND `icon` = 'share-alt';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_timeline_menu_item_actions_all' AND `module` = 'bx_timeline' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'circle' WHERE `set_name` = 'bx_timeline_menu_post_attachments' AND `module` = 'bx_timeline' AND `name` = 'add-video-record' AND `icon` = 'fas circle';
UPDATE `sys_menu_items` SET `icon` = 'square-check' WHERE `set_name` = 'bx_timeline_menu_post_attachments' AND `module` = 'bx_timeline' AND `name` = 'add-poll' AND `icon` = 'tasks';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_timeline' AND `name` = 'create-item' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_timeline' AND `name` = 'create-item' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_timeline' AND `name` = 'profile-stats-my-timeline' AND `icon` = 'far clock';
