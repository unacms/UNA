-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `order`)
SELECT `category_id`, 'sys_upgrade_series', '_adm_stg_cpt_option_sys_upgrade_series', '', 'text', 14
FROM `sys_options`
WHERE `name` = 'sys_upgrade_channel'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_upgrade_series');
