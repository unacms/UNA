-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Tracking defaults only change for new installations. Preserve both choices on existing sites.
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT `id`, 'bx_analytics_bot_retention_days', '_bx_analytics_adm_stg_cpt_bot_retention_days', '_bx_analytics_adm_stg_inf_bot_retention_days', '0', 'digit', '', '', '', '', 11
FROM `sys_options_categories` WHERE `name` = 'bx_analytics_privacy'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_analytics_bot_retention_days')
ORDER BY `id` LIMIT 1;
