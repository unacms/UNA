-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
SELECT 'sys_cmts', 'approved', h.`id` FROM `sys_alerts_handlers` h
WHERE h.`name`='bx_notifications' AND NOT EXISTS (
    SELECT 1 FROM `sys_alerts` a WHERE a.`unit`='sys_cmts' AND a.`action`='approved' AND a.`handler_id`=h.`id`
);
