-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install

INSERT INTO `bx_notifications_handlers` (`group`, `type`, `alert_unit`, `alert_action`, `content`)
SELECT 'sys_cmts_object_approved', 'insert', 'sys_cmts', 'approved', 'a:3:{s:11:"module_name";s:6:"system";s:13:"module_method";s:34:"get_notifications_comment_approved";s:12:"module_class";s:17:"TemplCmtsServices";}' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `bx_notifications_handlers` WHERE `alert_unit`='sys_cmts' AND `alert_action`='approved' AND `type`='insert');

INSERT INTO `bx_notifications_settings` (`group`, `handler_id`, `delivery`, `type`, `title`, `order`)
SELECT 'content_updated', h.`id`, d.`delivery`, 'personal', '_bx_ntfs_alert_action_approved_personal', 48
FROM `bx_notifications_handlers` h
CROSS JOIN (SELECT 'site' AS `delivery` UNION ALL SELECT 'email' UNION ALL SELECT 'push') d
WHERE h.`alert_unit`='sys_cmts' AND h.`alert_action`='approved' AND h.`type`='insert' AND h.`group`='sys_cmts_object_approved'
AND NOT EXISTS (
    SELECT 1 FROM `bx_notifications_settings` s WHERE s.`handler_id`=h.`id` AND s.`type`='personal' AND s.`delivery`=d.`delivery`
);
