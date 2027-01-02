-- UNA-Migration-Scope: enable
-- UNA-Migration-Min-System-Version: 15.0.0-RC5

DELETE a FROM `sys_alerts` a INNER JOIN `sys_alerts_handlers` h ON h.`id` = a.`handler_id`
WHERE h.`name` = 'bx_anon_follow' AND h.`class` = 'BxAnonFollowAlertsResponse';
DELETE FROM `sys_alerts_handlers` WHERE `name` = 'bx_anon_follow' AND `class` = 'BxAnonFollowAlertsResponse';
DELETE FROM `sys_injections` WHERE `name` = 'bx_anon_follow' AND `key` = 'injection_header';
UPDATE `sys_menu_items` SET `active` = 0, `active_api` = 0 WHERE `module` = 'bx_anon_follow' AND `name` = 'anon-follow';
