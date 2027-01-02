-- UNA-Migration-Scope: enable
-- UNA-Migration-Min-System-Version: 15.0.0-RC5

DELETE a FROM `sys_alerts` a INNER JOIN `sys_alerts_handlers` h ON a.`handler_id` = h.`id`
WHERE h.`name` = 'bx_new_comments' AND a.`unit` = 'comment' AND a.`action` = 'menu_custom_item';
DELETE FROM `sys_alerts_handlers` WHERE `name` = 'bx_new_comments' AND `class` = 'BxNewCommentsAlertsResponse';
