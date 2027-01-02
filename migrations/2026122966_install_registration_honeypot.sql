-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`) SELECT `id`, 'sys_account_signup_honeypot', '_adm_stg_cpt_option_sys_account_signup_honeypot', '_adm_stg_inf_option_sys_account_signup_honeypot', '', 'checkbox', '', '', '', 71 FROM `sys_options_categories` WHERE `name` = 'account' AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_account_signup_honeypot');
