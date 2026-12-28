-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `id`, 'sys_connect_join_url', '_adm_stg_cpt_option_sys_connect_join_url', '', 'digit', '', '', '', 23 FROM `sys_options_categories` WHERE `name`='account' AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name`='sys_connect_join_url') LIMIT 1;
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `id`, 'sys_connect_login_url', '_adm_stg_cpt_option_sys_connect_login_url', '', 'digit', '', '', '', 24 FROM `sys_options_categories` WHERE `name`='account' AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name`='sys_connect_login_url') LIMIT 1;
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `id`, 'sys_connect_return_page', '_adm_stg_cpt_option_sys_connect_return_page', '', 'checkbox', '', '', '', 25 FROM `sys_options_categories` WHERE `name`='account' AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name`='sys_connect_return_page') LIMIT 1;
