-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Analytics: pages bots request get a setting of their own and a retention of their own, with
-- the same values as new installs (recorded, kept as long as the rest), and the hidden cursor
-- of their daily compaction. sys_options has a unique name, the NOT EXISTS keeps the run harmless anyway.
UPDATE `sys_options` SET `order` = 10 WHERE `name` = 'bx_analytics_limit_visits' AND `order` = 9;
UPDATE `sys_options` SET `order` = 9 WHERE `name` = 'bx_analytics_limit_hits' AND `order` = 8;
UPDATE `sys_options` SET `order` = 8 WHERE `name` = 'bx_analytics_track_actions' AND `order` = 7;

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT (SELECT `id` FROM (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_analytics_tracking' ORDER BY `id` LIMIT 1) AS `ref`), 'bx_analytics_track_bot_pages', '_bx_analytics_adm_stg_cpt_track_bot_pages', '_bx_analytics_adm_stg_inf_track_bot_pages', 'on', 'checkbox', '', '', '', '', 7 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_analytics_track_bot_pages')
  AND EXISTS (SELECT 1 FROM `sys_options_categories` WHERE `name` = 'bx_analytics_tracking');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT (SELECT `id` FROM (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_analytics_privacy' ORDER BY `id` LIMIT 1) AS `ref`), 'bx_analytics_bot_pages_retention_days', '_bx_analytics_adm_stg_cpt_bot_pages_retention_days', '_bx_analytics_adm_stg_inf_bot_pages_retention_days', '0', 'digit', '', '', '', '', 10 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_analytics_bot_pages_retention_days')
  AND EXISTS (SELECT 1 FROM `sys_options_categories` WHERE `name` = 'bx_analytics_privacy');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT (SELECT `id` FROM (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_analytics_system' ORDER BY `id` LIMIT 1) AS `ref`), 'bx_analytics_bot_pages_compacted', '', '', 'text', '', '', '', '', 3 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_analytics_bot_pages_compacted')
  AND EXISTS (SELECT 1 FROM `sys_options_categories` WHERE `name` = 'bx_analytics_system');
