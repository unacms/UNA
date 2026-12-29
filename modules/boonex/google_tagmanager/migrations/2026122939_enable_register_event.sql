-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
SELECT 'account', 'added', `h`.`id`
FROM `sys_alerts_handlers` AS `h`
WHERE `h`.`name` = 'bx_googletagman'
  AND NOT EXISTS (
    SELECT 1 FROM `sys_alerts` AS `a`
    WHERE `a`.`handler_id` = `h`.`id` AND `a`.`unit` = 'account' AND `a`.`action` = 'added'
  );
