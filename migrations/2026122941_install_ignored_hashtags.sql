-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `id`, 'sys_metatags_hashtags_ignored', '_adm_stg_cpt_option_sys_metatags_hashtags_ignored', '_adm_stg_inf_option_sys_metatags_hashtags_ignored', '', 'text', '', '', '', 104
FROM `sys_options_categories` WHERE `name` = 'sys_hashtags'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_metatags_hashtags_ignored');
