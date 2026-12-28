-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Site metrics: the sys_objects_metrics registry, the Studio > Settings > Metrics options, the daily
-- certificate check and the /observability/metrics route (a sys_rewrite_rules row, served by r.php).

CREATE TABLE IF NOT EXISTS `sys_objects_metrics` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `object` varchar(128) NOT NULL,
  `module` varchar(32) NOT NULL,
  `title` varchar(255) NOT NULL,
  `help` varchar(255) NOT NULL,
  `type` enum('gauge','counter') NOT NULL DEFAULT 'gauge',
  `class_name` varchar(128) NOT NULL,
  `class_file` varchar(255) NOT NULL,
  `order` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object` (`object`)
);

INSERT IGNORE INTO `sys_objects_metrics` (`object`, `module`, `title`, `help`, `type`, `class_name`, `class_file`, `order`) VALUES
('una_users', 'system', '_sys_metric_users', 'Registered users.', 'gauge', 'BxDolMetricSystem', '', 1),
('una_users_new_today', 'system', '_sys_metric_users_new_today', 'Users registered today.', 'gauge', 'BxDolMetricSystem', '', 2),
('una_users_online', 'system', '_sys_metric_users_online', 'Users active now.', 'gauge', 'BxDolMetricSystem', '', 3),
('una_cron_last_success_timestamp_seconds', 'system', '_sys_metric_cron_last_success', 'Unix time of the last cron run in which every job succeeded.', 'gauge', 'BxDolMetricSystem', '', 4),
('una_ssl_cert_expiry_timestamp_seconds', 'system', '_sys_metric_ssl_cert_expiry', 'Unix time when the site certificate expires.', 'gauge', 'BxDolMetricSystem', '', 5);

-- Hidden options the cron and the certificate check write

INSERT IGNORE INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT `id`, 'sys_cron_success_time', '_adm_stg_cpt_option_sys_cron_success_time', '', '0', 'digit', '', '', '', '', 3 FROM `sys_options_categories` WHERE `name` = 'hidden';

INSERT IGNORE INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT `id`, 'sys_ssl_expiry_time', '_adm_stg_cpt_option_sys_ssl_expiry_time', '', '0', 'digit', '', '', '', '', 13 FROM `sys_options_categories` WHERE `name` = 'hidden';

-- Studio > Settings > Metrics

INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`)
SELECT `id`, 'sys_metrics', '_adm_stg_cpt_category_sys_metrics', 0, 5 FROM `sys_options_types` WHERE `name` = 'advanced';

INSERT IGNORE INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT `id`, 'sys_metrics_enabled', '_adm_stg_cpt_option_sys_metrics_enabled', '_adm_stg_inf_option_sys_metrics_enabled', '', 'checkbox', '', '', '', '', 1 FROM `sys_options_categories` WHERE `name` = 'sys_metrics';

INSERT IGNORE INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT `id`, 'sys_metrics_token', '_adm_stg_cpt_option_sys_metrics_token', '_adm_stg_inf_option_sys_metrics_token', '', 'digit', '', '', '', '', 2 FROM `sys_options_categories` WHERE `name` = 'sys_metrics';

INSERT IGNORE INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT `id`, 'sys_metrics_active', '_adm_stg_cpt_option_sys_metrics_active', '', 'una_users,una_users_new_today,una_users_online,una_cron_last_success_timestamp_seconds,una_ssl_cert_expiry_timestamp_seconds', 'list', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:19:"get_options_metrics";s:6:"params";a:0:{}s:5:"class";s:26:"TemplServicesObservability";}', '', '', '', 3 FROM `sys_options_categories` WHERE `name` = 'sys_metrics';

INSERT IGNORE INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT `id`, 'sys_metrics_cache_time', '_adm_stg_cpt_option_sys_metrics_cache_time', '_adm_stg_inf_option_sys_metrics_cache_time', '60', 'digit', '', 'Segment', 'a:2:{s:3:"min";i:0;s:3:"max";i:3600;}', '_adm_stg_cpt_option_sys_metrics_cache_time_err', 4 FROM `sys_options_categories` WHERE `name` = 'sys_metrics';

-- Daily certificate expiry check. sys_cron_jobs has no unique key on the name.

INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `service_call`)
SELECT 'sys_metrics', '17 4 * * *', 'BxDolCronMetrics', 'inc/classes/BxDolCronMetrics.php', '' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_cron_jobs` WHERE `name` = 'sys_metrics');

-- Route

INSERT INTO `sys_rewrite_rules` (`preg`, `service`, `active`)
SELECT '^observability/metrics/?$', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:7:"metrics";s:6:"params";a:0:{}s:5:"class";s:26:"TemplServicesObservability";}', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_rewrite_rules` WHERE `preg` = '^observability/metrics/?$');
