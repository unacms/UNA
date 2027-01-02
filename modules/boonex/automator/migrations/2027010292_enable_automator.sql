-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
SET @sName = 'bx_automator';
SET @iOrder = (SELECT COALESCE(MAX(`order`), 0) + 1 FROM `sys_options_types` WHERE `group` = 'modules');
INSERT INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`)
SELECT 'modules', @sName, '_bx_automator', 'bx_automator@modules/boonex/automator/|std-icon.svg', @iOrder FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options_types` WHERE `name` = @sName);
SET @iType = (SELECT `id` FROM `sys_options_types` WHERE `name` = @sName);
INSERT INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`)
SELECT @iType, 'bx_automator_rules', '_bx_automator_rules', 0, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options_categories` WHERE `name` = 'bx_automator_rules');
SET @iCategory = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_automator_rules');
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `check`, `check_params`, `check_error`, `order`)
SELECT @iCategory, 'bx_automator_welcome', '_bx_automator_welcome', '0', 'digit', 'Preg', 'a:1:{i:0;s:15:"/^[0-9]{1,4}$/D";}', '_bx_automator_error_days', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_automator_welcome');
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `check`, `check_params`, `check_error`, `order`)
SELECT @iCategory, 'bx_automator_inactive', '_bx_automator_inactive', '0', 'digit', 'Preg', 'a:1:{i:0;s:15:"/^[0-9]{1,4}$/D";}', '_bx_automator_error_days', 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_automator_inactive');
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `check`, `check_params`, `check_error`, `order`)
SELECT @iCategory, 'bx_automator_batch', '_bx_automator_batch', '10', 'digit', 'Preg', 'a:1:{i:0;s:22:"/^([1-9][0-9]?|100)$/D";}', '_bx_automator_error_batch', 3 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_automator_batch');
INSERT INTO `sys_email_templates` (`Module`, `NameSystem`, `Name`, `Subject`, `Body`)
SELECT @sName, '_bx_automator_et_welcome_name', 'bx_automator_welcome', '_bx_automator_et_welcome_subject', '_bx_automator_et_welcome_body' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'bx_automator_welcome');
INSERT INTO `sys_email_templates` (`Module`, `NameSystem`, `Name`, `Subject`, `Body`)
SELECT @sName, '_bx_automator_et_inactive_name', 'bx_automator_inactive', '_bx_automator_et_inactive_subject', '_bx_automator_et_inactive_body' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'bx_automator_inactive');
INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `service_call`)
SELECT @sName, '*/5 * * * *', 'BxAutomatorCron', 'modules/boonex/automator/classes/BxAutomatorCron.php', '' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_cron_jobs` WHERE `name` = @sName);
