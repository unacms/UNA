-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT `id`, 'sys_browse_infinite_scroll', '_adm_stg_cpt_option_sys_browse_infinite_scroll', '_adm_stg_inf_option_sys_browse_infinite_scroll', '', 'checkbox', '', '', '', '', 111
FROM `sys_options_categories` WHERE `name` = 'sys_search'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_browse_infinite_scroll');
