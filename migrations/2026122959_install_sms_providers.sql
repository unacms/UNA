-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

INSERT INTO `sys_objects_sms` (`object`, `title`, `override_class_name`, `override_class_file`)
SELECT 'sys_gatewayapi', 'GatewayAPI', 'BxDolSmsGatewayApi', ''
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_sms` WHERE `object` = 'sys_gatewayapi');

INSERT INTO `sys_objects_sms` (`object`, `title`, `override_class_name`, `override_class_file`)
SELECT 'sys_bulksms', 'BulkSMS', 'BxDolSmsBulkSms', ''
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_sms` WHERE `object` = 'sys_bulksms');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_sms_gatewayapi_token', '_adm_stg_cpt_option_sys_sms_gatewayapi_token', '', 'secret', '', '', '', 31
FROM `sys_options` WHERE `name` = 'sys_sms_default'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_sms_gatewayapi_token');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_sms_gatewayapi_sender', '_adm_stg_cpt_option_sys_sms_gatewayapi_sender', '', 'digit', '', '', '', 32
FROM `sys_options` WHERE `name` = 'sys_sms_default'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_sms_gatewayapi_sender');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_sms_gatewayapi_eu', '_adm_stg_cpt_option_sys_sms_gatewayapi_eu', '', 'checkbox', '', '', '', 33
FROM `sys_options` WHERE `name` = 'sys_sms_default'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_sms_gatewayapi_eu');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_sms_bulksms_token_id', '_adm_stg_cpt_option_sys_sms_bulksms_token_id', '', 'secret', '', '', '', 41
FROM `sys_options` WHERE `name` = 'sys_sms_default'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_sms_bulksms_token_id');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_sms_bulksms_token_secret', '_adm_stg_cpt_option_sys_sms_bulksms_token_secret', '', 'secret', '', '', '', 42
FROM `sys_options` WHERE `name` = 'sys_sms_default'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_sms_bulksms_token_secret');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_sms_bulksms_sender', '_adm_stg_cpt_option_sys_sms_bulksms_sender', '', 'digit', '', '', '', 43
FROM `sys_options` WHERE `name` = 'sys_sms_default'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_sms_bulksms_sender');
