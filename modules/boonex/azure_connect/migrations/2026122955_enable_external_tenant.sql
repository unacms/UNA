-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `order`, `extra`)
SELECT 'bx_azrcon_external_tenant', '', `category_id`, '_bx_azrcon_option_external_tenant', 'digit', '', '', 21, ''
FROM `sys_options` WHERE `name` = 'bx_azrcon_tenant_id'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_azrcon_external_tenant');
