

-- --------------------------------------------------------


CREATE TABLE `sys_audit` (
  `id` int(11) unsigned NOT NULL auto_increment, 
  `added` int(11) NOT NULL, 
  `profile_id` int(10) NOT NULL, 
  `profile_title` varchar(255) NOT NULL, 
  `content_id` int(10) NOT NULL, 
  `content_title` varchar(255) NOT NULL, 
  `content_module` varchar(32) NOT NULL default '',
  `content_info_object` varchar(32) NOT NULL default '',
  `context_profile_id` int(10) NOT NULL, 
  `context_profile_title` varchar(255) NOT NULL, 
  `action_lang_key` varchar(255) NOT NULL, 
  `action_lang_key_params` text NOT NULL,
  `extras` text NOT NULL,
  PRIMARY KEY (`id`)
);

CREATE TABLE `sys_admin_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `added` int(11) NOT NULL,
  `profile_id` int(11) NOT NULL DEFAULT 0,
  `source` enum('studio','agent','mcp','api','cli') NOT NULL DEFAULT 'studio',
  `agent_id` int(11) NOT NULL DEFAULT 0,
  `thread_id` varchar(255) NOT NULL DEFAULT '',
  `object_type` varchar(128) NOT NULL DEFAULT '',
  `object_id` varchar(255) NOT NULL DEFAULT '',
  `action` varchar(64) NOT NULL DEFAULT '',
  `before` longtext NOT NULL,
  `after` longtext NOT NULL,
  `ip` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `added` (`added`),
  KEY `profile_id` (`profile_id`),
  KEY `source` (`source`),
  KEY `object_type` (`object_type`)
);

-- --------------------------------------------------------

--
-- Logs Objects
--

CREATE TABLE `sys_objects_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object` varchar(64) NOT NULL,
  `module` varchar(32) NOT NULL,
  `logs_storage` varchar(32) NOT NULL,
  `title` varchar(255) NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT '1',
  `class_name` varchar(255) NOT NULL,
  `class_file` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
);

INSERT INTO `sys_objects_logs` (`object`, `module`, `logs_storage`, `title`, `active`, `class_name`, `class_file`) VALUES
('sys_debug', 'system', 'Auto', '_sys_log_debug', 1, '', ''),
('sys_sms', 'system', 'Auto', '_sys_log_sms', 1, '', ''),
('sys_push', 'system', 'Auto', '_sys_log_push', 1, '', ''),
('sys_payments', 'system', 'Auto', '_sys_log_payments', 1, '', ''),
('sys_cron_jobs', 'system', 'Auto', '_sys_log_cron_jobs', 0, '', ''),
('sys_transcoder', 'system', 'Auto', '_sys_log_transcoder', 1, '', ''),
('sys_background_jobs', 'system', 'Auto', '_sys_log_background_jobs', 1, '', '');

-- Logger 

CREATE TABLE `sys_logger` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `level`      VARCHAR(16)     NOT NULL,
    `message`    TEXT            NOT NULL,
    `context`    TEXT            NULL,
    `channel`    VARCHAR(64)     NOT NULL DEFAULT 'system',
    `created_at` DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),

    PRIMARY KEY (`id`),
    INDEX `idx_level`      (`level`),
    INDEX `idx_channel`    (`channel`),
    INDEX `idx_created_at` (`created_at`)
);

