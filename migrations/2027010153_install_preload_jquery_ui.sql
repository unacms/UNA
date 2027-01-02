-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT c.`id`, 'sys_preload_jquery_ui', '_adm_stg_cpt_option_sys_preload_jquery_ui', '', '', 'checkbox', '', '', '', 110
FROM `sys_options_categories` c
JOIN `sys_options_types` t ON t.`id` = c.`type_id`
WHERE t.`name` = 'advanced' AND c.`name` = 'sys_interface'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_preload_jquery_ui');
