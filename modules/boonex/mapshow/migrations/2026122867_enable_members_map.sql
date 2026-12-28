-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

SET @iMapHandler = (SELECT `id` FROM `sys_alerts_handlers` WHERE `name` = 'bx_mapshow' AND `class` = 'BxMapShowAlertsResponse' LIMIT 1);
DELETE FROM `sys_alerts` WHERE `handler_id` = @iMapHandler AND `unit` = 'account' AND `action` = 'added';
INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
SELECT 'profile', `a`.`action`, @iMapHandler FROM (SELECT 'edit' AS `action` UNION ALL SELECT 'delete') AS `a`
WHERE @iMapHandler IS NOT NULL AND NOT EXISTS
(SELECT 1 FROM `sys_alerts` AS `s` WHERE `s`.`handler_id` = @iMapHandler AND `s`.`unit` = 'profile' AND `s`.`action` = `a`.`action`);
