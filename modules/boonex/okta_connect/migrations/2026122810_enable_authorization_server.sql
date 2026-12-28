-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `order`, `extra`)
SELECT 'bx_oktacon_server', 'default', `category_id`, '_bx_oktacon_option_server', 'digit', '', '', 21, ''
FROM `sys_options` WHERE `name` = 'bx_oktacon_domain'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_oktacon_server');
