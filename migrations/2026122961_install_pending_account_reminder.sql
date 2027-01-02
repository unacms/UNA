-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

INSERT IGNORE INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_account_pending_reminder', '_adm_stg_cpt_option_sys_account_pending_reminder', 'off', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:29:"get_pending_account_reminders";s:5:"class";s:18:"BaseServiceAccount";}', '', '', 3 FROM `sys_options` WHERE `name` = 'enable_notification_account';

INSERT INTO `sys_email_templates` (`Module`, `NameSystem`, `Name`, `Subject`, `Body`)
SELECT 'system', '_sys_et_txt_name_system_account_pending', 't_PendingAccounts', '_sys_et_txt_subject_account_pending', '_sys_et_txt_body_account_pending'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 't_PendingAccounts');
