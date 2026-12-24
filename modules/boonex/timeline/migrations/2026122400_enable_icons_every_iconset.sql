-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'mail' WHERE `set_name` = 'bx_timeline_menu_item_share' AND `module` = 'bx_timeline' AND `name` = 'item-send' AND `icon` = 'envelope';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-pin' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-unpin' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-stick' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-unstick' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'award' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-promote' AND `icon` = 'certificate ';
UPDATE `sys_menu_items` SET `icon` = 'award' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-unpromote' AND `icon` = 'certificate';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'user-x' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-mute' AND `icon` = 'user-slash';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-edit' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `module` = 'bx_timeline' AND `name` = 'item-delete' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'message-circle' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-comment' AND `icon` = 'comment';
UPDATE `sys_menu_items` SET `icon` = 'share-2' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-share' AND `icon` = 'share-alt';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `module` = 'bx_timeline' AND `name` = 'item-more' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_timeline_menu_item_actions_all' AND `module` = 'bx_timeline' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'circle' WHERE `set_name` = 'bx_timeline_menu_post_attachments' AND `module` = 'bx_timeline' AND `name` = 'add-video-record' AND `icon` = 'fas circle';
UPDATE `sys_menu_items` SET `icon` = 'square-check' WHERE `set_name` = 'bx_timeline_menu_post_attachments' AND `module` = 'bx_timeline' AND `name` = 'add-poll' AND `icon` = 'tasks';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_timeline' AND `name` = 'create-item' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_timeline' AND `name` = 'create-item' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'trigger_profile_view_submenu' AND `module` = 'bx_timeline' AND `name` = 'timeline-view' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'trigger_group_view_submenu' AND `module` = 'bx_timeline' AND `name` = 'timeline-view' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_timeline' AND `name` = 'profile-stats-my-timeline' AND `icon` = 'far clock';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_timeline_mute' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_timeline_administration' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_timeline_common' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';

-- 2026112195_lucide_icon_names, which the baseline folded, had the same condition on sites that ran it before.
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'bx_events_view_submenu' AND `name` = 'timeline-view' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'bx_groups_view_submenu' AND `name` = 'timeline-view' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'bx_organizations_view_submenu' AND `name` = 'timeline-view' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'bx_persons_view_submenu' AND `name` = 'timeline-view' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'message-circle' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `name` = 'item-comment' AND `icon` = 'comment';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `name` = 'item-more' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'share-2' WHERE `set_name` = 'bx_timeline_menu_item_actions' AND `name` = 'item-share' AND `icon` = 'share-alt';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_timeline_menu_item_actions_all' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `name` = 'item-delete' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `name` = 'item-edit' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'user-x' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `name` = 'item-mute' AND `icon` = 'user-slash';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `name` = 'item-notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `name` = 'item-pin' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'award' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `name` = 'item-promote' AND `icon` = 'certificate ';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `name` = 'item-stick' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `name` = 'item-unpin' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'award' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `name` = 'item-unpromote' AND `icon` = 'certificate';
UPDATE `sys_menu_items` SET `icon` = 'pin' WHERE `set_name` = 'bx_timeline_menu_item_manage' AND `name` = 'item-unstick' AND `icon` = 'thumbtack';
UPDATE `sys_menu_items` SET `icon` = 'mail' WHERE `set_name` = 'bx_timeline_menu_item_share' AND `name` = 'item-send' AND `icon` = 'envelope';
UPDATE `sys_menu_items` SET `icon` = 'square-check' WHERE `set_name` = 'bx_timeline_menu_post_attachments' AND `name` = 'add-poll' AND `icon` = 'tasks';
UPDATE `sys_menu_items` SET `icon` = 'circle' WHERE `set_name` = 'bx_timeline_menu_post_attachments' AND `name` = 'add-video-record' AND `icon` = 'fas circle';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_add_content_links' AND `name` = 'create-item' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_create_post' AND `name` = 'create-item' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'sys_profile_stats' AND `name` = 'profile-stats-my-timeline' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'trigger_group_view_submenu' AND `name` = 'timeline-view' AND `icon` = 'far clock';
UPDATE `sys_menu_items` SET `icon` = 'clock' WHERE `set_name` = 'trigger_profile_view_submenu' AND `name` = 'timeline-view' AND `icon` = 'far clock';

-- 2026122100_enable_update_tab moved and renamed it again.
-- The old defaults were appended in installation order. Leave Studio reorders
-- and extended menus alone. The Plus menu has a separate set of items.
SET @bx_timeline_default_tabs = (
    SELECT COUNT(*) IN (2, 3)
        AND GROUP_CONCAT(`order` ORDER BY `id`) IN ('1,2', '1,2,3')
        AND COUNT(DISTINCT `name`) = COUNT(*)
        AND SUM(`name` IN ('create-item', 'create-post', 'create-discussion')) = COUNT(*)
    FROM `sys_menu_items` WHERE `set_name` = 'sys_create_post'
);
UPDATE `sys_menu_items` SET `order` = 0
WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_timeline' AND `name` = 'create-item'
    AND @bx_timeline_default_tabs AND `order` > 1 AND `icon` = 'clock';
UPDATE `sys_menu_items` SET `icon` = 'square-pen'
WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_timeline' AND `name` = 'create-item' AND `icon` = 'clock';
