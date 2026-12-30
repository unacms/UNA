

-- --------------------------------------------------------


--
-- Table structure for table 'sys_statistics'
--

CREATE TABLE `sys_statistics` (
  `id` int(11) unsigned NOT NULL auto_increment,
  `module` varchar(32) NOT NULL default '',
  `name` varchar(64) NOT NULL default '',
  `title` varchar(255) NOT NULL default '',
  `link` varchar(255) NOT NULL default '',
  `icon` varchar(32) NOT NULL default '',
  `query` text NOT NULL default '',
  `order` int(11) NOT NULL default '0',
  PRIMARY KEY  (`ID`),
  UNIQUE KEY `name` (`name`)
);

INSERT INTO `sys_statistics` (`module`, `name`, `title`, `link`, `icon`, `query`, `order`) VALUES
('system', 'sys_accounts', '_sys_accounts', '', 'user-round', 'SELECT COUNT(*) FROM `sys_accounts` WHERE 1', 1);

-- --------------------------------------------------------

CREATE TABLE `sys_objects_chart` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object` varchar(32) NOT NULL,
  `title` varchar(255) NOT NULL,
  `table` varchar(255) NOT NULL,
  `field_date_ts` varchar(255) NOT NULL,
  `field_date_dt` varchar(255) NOT NULL,
  `field_status` varchar(255) NOT NULL,
  `column_date` int(11) NOT NULL DEFAULT '0',
  `column_count` int(11) NOT NULL DEFAULT '1',
  `type` varchar(255) NOT NULL,
  `options` text NOT NULL,
  `query` text NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT '1',
  `order` int(11) NOT NULL,
  `class_name` varchar(32) NOT NULL default '',
  `class_file` varchar(256) NOT NULL default '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object` (`object`)
);

INSERT INTO `sys_objects_chart` (`object`, `title`, `table`, `field_date_ts`, `field_date_dt`, `field_status`, `query`, `active`, `order`, `class_name`, `class_file`) VALUES
('sys_accounts_growth', '_sys_chart_accounts_growth', 'sys_accounts', 'added', '', '', '', 1, 1, 'BxDolChartGrowth', ''),
('sys_accounts_growth_speed', '_sys_chart_accounts_growth_speed', 'sys_accounts', 'added', '', '', '', 1, 1, 'BxDolChartGrowthSpeed', '');

-- --------------------------------------------------------

--
-- Site metrics (`/observability/metrics`), one row per metric a module can offer.
--
CREATE TABLE `sys_objects_metrics` (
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

INSERT INTO `sys_objects_metrics` (`object`, `module`, `title`, `help`, `type`, `class_name`, `class_file`, `order`) VALUES
('una_users', 'system', '_sys_metric_users', 'Registered users.', 'gauge', 'BxDolMetricSystem', '', 1),
('una_users_new_today', 'system', '_sys_metric_users_new_today', 'Users registered today.', 'gauge', 'BxDolMetricSystem', '', 2),
('una_users_online', 'system', '_sys_metric_users_online', 'Users active now.', 'gauge', 'BxDolMetricSystem', '', 3),
('una_cron_last_success_timestamp_seconds', 'system', '_sys_metric_cron_last_success', 'Unix time of the last cron run in which every job succeeded.', 'gauge', 'BxDolMetricSystem', '', 4),
('una_ssl_cert_expiry_timestamp_seconds', 'system', '_sys_metric_ssl_cert_expiry', 'Unix time when the site certificate expires.', 'gauge', 'BxDolMetricSystem', '', 5);
