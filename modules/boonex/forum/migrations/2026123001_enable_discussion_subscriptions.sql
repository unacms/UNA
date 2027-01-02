-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

UPDATE `sys_objects_connection` SET `override_class_name` = 'BxForumSubscribers', `override_class_file` = 'modules/boonex/forum/classes/BxForumSubscribers.php'
WHERE `object` = 'bx_forum_subscribers' AND `table` = 'bx_forum_subscribers' AND `override_class_name` = '' AND `override_class_file` = '';

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'bx_forum_view', 'bx_forum', 'subscribe-discussion', '_bx_forum_menu_item_title_system_subscribe', '_bx_forum_menu_item_title_subscribe', 'javascript:void(0)', 'bx_conn_action(this, \'bx_forum_subscribers\', \'add\', \'{content_id}\')', '', 'bell', '', 0, 2147483647, 1, 0, 7 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_view' AND `name` = 'subscribe-discussion');

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'bx_forum_view_more', 'bx_forum', 'unsubscribe-discussion', '_bx_forum_menu_item_title_system_unsubscribe', '_bx_forum_menu_item_title_unsubscribe', 'javascript:void(0)', 'bx_conn_action(this, \'bx_forum_subscribers\', \'remove\', \'{content_id}\')', '', 'bell-off', '', 2147483647, 1, 0, 7 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_view_more' AND `name` = 'unsubscribe-discussion');

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `order`)
SELECT 'bx_forum_view_actions', 'bx_forum', 'subscribe-discussion', '_bx_forum_menu_item_title_system_subscribe', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 10 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_view_actions' AND `name` = 'subscribe-discussion');

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `order`)
SELECT 'bx_forum_view_actions', 'bx_forum', 'unsubscribe-discussion', '_bx_forum_menu_item_title_system_unsubscribe', '', '', '', '', '', '', '', 0, 2147483647, '', 1, 0, 20 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_view_actions' AND `name` = 'unsubscribe-discussion');

INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
SELECT 'bx_notifications', a.action, h.id FROM `sys_alerts_handlers` h
CROSS JOIN (SELECT 'post' AS action UNION ALL SELECT 'get_list_by_type' UNION ALL SELECT 'push_recipients') a
WHERE h.name = 'bx_forum' AND NOT EXISTS (
    SELECT 1 FROM `sys_alerts` s WHERE s.handler_id = h.id AND s.unit = 'bx_notifications' AND s.action = a.action
);
