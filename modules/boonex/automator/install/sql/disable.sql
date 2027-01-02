SET @sName = 'bx_automator';
DELETE FROM `sys_cron_jobs` WHERE `name` = @sName;
DELETE FROM `sys_email_templates` WHERE `Module` = @sName;
DELETE FROM `sys_options` WHERE `name` IN ('bx_automator_welcome', 'bx_automator_inactive', 'bx_automator_batch');
DELETE FROM `sys_options_categories` WHERE `name` = 'bx_automator_rules';
DELETE FROM `sys_options_types` WHERE `name` = @sName;
