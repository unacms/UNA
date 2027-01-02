-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT `c`.`id`, 'bx_analytics_plausible_link', '_bx_analytics_adm_stg_cpt_plausible', '_bx_analytics_adm_stg_inf_plausible', '', 'secret', '', '', '', '', 11
FROM `sys_options_categories` AS `c`
WHERE `c`.`name` = 'bx_analytics_tracking'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_analytics_plausible_link');
