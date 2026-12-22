-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
SELECT c.`unit`, c.`action`, h.`id`
FROM (
    SELECT `alert_unit` AS `unit`, `alert_action_add` AS `action` FROM `sys_objects_content_info`
    UNION SELECT `alert_unit`, `alert_action_update` FROM `sys_objects_content_info`
    UNION SELECT `alert_unit`, `alert_action_delete` FROM `sys_objects_content_info`
    UNION SELECT 'system', 'install'
) c
JOIN `sys_alerts_handlers` h ON h.`name` = 'bx_elasticsearch'
LEFT JOIN `sys_alerts` a ON a.`handler_id` = h.`id` AND a.`unit` = c.`unit` AND a.`action` = c.`action`
WHERE c.`action` <> '' AND c.`unit` <> '' AND a.`id` IS NULL;
