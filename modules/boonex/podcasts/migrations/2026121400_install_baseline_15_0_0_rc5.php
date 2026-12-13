<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * UNA-Migration-Baseline-Covers: 2026112581_add_icon 2026112595_search_tab_off
 *
 * 15.0.0-RC4 to 15.0.0-RC5: what the install SQL of the two releases differs in, written by scripts/release/fold.php.
 */

BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_podcasts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `author` int(10) unsigned NOT NULL,
  `added` int(11) NOT NULL,
  `changed` int(11) NOT NULL,
  `thumb` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `text` text NOT NULL,
  `labels` text NOT NULL,
  `location` text NOT NULL,
  `subtitle` varchar(255) NOT NULL DEFAULT \'\',
  `category` varchar(64) NOT NULL DEFAULT \'\',
  `type` varchar(32) NOT NULL DEFAULT \'1\',
  `owner_name` varchar(255) NOT NULL DEFAULT \'\',
  `owner_email` varchar(255) NOT NULL DEFAULT \'\',
  `copyright` varchar(255) NOT NULL DEFAULT \'\',
  `link` varchar(255) NOT NULL DEFAULT \'\',
  `views` int(11) NOT NULL DEFAULT 0,
  `rate` float NOT NULL DEFAULT 0,
  `votes` int(11) NOT NULL DEFAULT 0,
  `rrate` float NOT NULL DEFAULT 0,
  `rvotes` int(11) NOT NULL DEFAULT 0,
  `score` int(11) NOT NULL DEFAULT 0,
  `sc_up` int(11) NOT NULL DEFAULT 0,
  `sc_down` int(11) NOT NULL DEFAULT 0,
  `favorites` int(11) NOT NULL DEFAULT 0,
  `comments` int(11) NOT NULL DEFAULT 0,
  `reports` int(11) NOT NULL DEFAULT 0,
  `featured` int(11) NOT NULL DEFAULT 0,
  `cf` int(11) NOT NULL DEFAULT 1,
  `allow_view_to` varchar(16) NOT NULL DEFAULT \'3\',
  `status` enum(\'active\',\'awaiting\',\'failed\',\'hidden\') NOT NULL DEFAULT \'active\',
  `status_admin` enum(\'active\',\'hidden\',\'pending\') NOT NULL DEFAULT \'active\',
  PRIMARY KEY (`id`),
  FULLTEXT KEY `title_text` (`title`,`text`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `profile_id` int(10) unsigned NOT NULL,
  `remote_id` varchar(128) NOT NULL,
  `path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `mime_type` varchar(128) NOT NULL,
  `ext` varchar(32) NOT NULL,
  `size` bigint(20) NOT NULL,
  `dimensions` varchar(12) NOT NULL,
  `duration` int(11) NOT NULL,
  `added` int(11) NOT NULL,
  `modified` int(11) NOT NULL,
  `private` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remote_id` (`remote_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_photos_resized` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `profile_id` int(10) unsigned NOT NULL,
  `remote_id` varchar(128) NOT NULL,
  `path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `mime_type` varchar(128) NOT NULL,
  `ext` varchar(32) NOT NULL,
  `size` bigint(20) NOT NULL,
  `added` int(11) NOT NULL,
  `modified` int(11) NOT NULL,
  `private` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remote_id` (`remote_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_sounds_resized` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `profile_id` int(10) unsigned NOT NULL,
  `remote_id` varchar(128) NOT NULL,
  `path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `mime_type` varchar(128) NOT NULL,
  `ext` varchar(32) NOT NULL,
  `size` bigint(20) NOT NULL,
  `added` int(11) NOT NULL,
  `modified` int(11) NOT NULL,
  `private` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remote_id` (`remote_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_files2podcasts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `content_id` int(10) unsigned NOT NULL,
  `file_id` int(11) NOT NULL,
  `author` int(10) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `views` int(11) NOT NULL,
  `rate` float NOT NULL,
  `votes` int(11) NOT NULL,
  `score` int(11) NOT NULL DEFAULT 0,
  `sc_up` int(11) NOT NULL DEFAULT 0,
  `sc_down` int(11) NOT NULL DEFAULT 0,
  `favorites` int(11) NOT NULL DEFAULT 0,
  `comments` int(11) NOT NULL,
  `reports` int(11) NOT NULL DEFAULT 0,
  `featured` int(11) NOT NULL DEFAULT 0,
  `cf` int(11) NOT NULL DEFAULT 1,
  `data` text NOT NULL,
  `exif` text NOT NULL,
  `order` int(11) NOT NULL,
  `season` int(11) NOT NULL DEFAULT 0,
  `episode` int(11) NOT NULL DEFAULT 0,
  `published` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `file_content` (`file_id`,`content_id`),
  KEY `content_id` (`content_id`),
  KEY `published` (`content_id`,`published`),
  FULLTEXT KEY `search_fields` (`title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_cmts` (
  `cmt_id` int(11) NOT NULL AUTO_INCREMENT,
  `cmt_parent_id` int(11) NOT NULL DEFAULT 0,
  `cmt_vparent_id` int(11) NOT NULL DEFAULT 0,
  `cmt_object_id` int(11) NOT NULL DEFAULT 0,
  `cmt_author_id` int(11) NOT NULL DEFAULT 0,
  `cmt_level` int(11) NOT NULL DEFAULT 0,
  `cmt_text` text NOT NULL,
  `cmt_mood` tinyint(4) NOT NULL DEFAULT 0,
  `cmt_rate` int(11) NOT NULL DEFAULT 0,
  `cmt_rate_count` int(11) NOT NULL DEFAULT 0,
  `cmt_time` int(11) unsigned NOT NULL DEFAULT 0,
  `cmt_replies` int(11) NOT NULL DEFAULT 0,
  `cmt_pinned` int(11) NOT NULL DEFAULT 0,
  `cmt_cf` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`cmt_id`),
  KEY `cmt_object_id` (`cmt_object_id`,`cmt_parent_id`),
  FULLTEXT KEY `search_fields` (`cmt_text`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_cmts_notes` (
  `cmt_id` int(11) NOT NULL AUTO_INCREMENT,
  `cmt_parent_id` int(11) NOT NULL DEFAULT 0,
  `cmt_vparent_id` int(11) NOT NULL DEFAULT 0,
  `cmt_object_id` int(11) NOT NULL DEFAULT 0,
  `cmt_author_id` int(11) NOT NULL DEFAULT 0,
  `cmt_level` int(11) NOT NULL DEFAULT 0,
  `cmt_text` text NOT NULL,
  `cmt_mood` tinyint(4) NOT NULL DEFAULT 0,
  `cmt_rate` int(11) NOT NULL DEFAULT 0,
  `cmt_rate_count` int(11) NOT NULL DEFAULT 0,
  `cmt_time` int(11) unsigned NOT NULL DEFAULT 0,
  `cmt_replies` int(11) NOT NULL DEFAULT 0,
  `cmt_pinned` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`cmt_id`),
  KEY `cmt_object_id` (`cmt_object_id`,`cmt_parent_id`),
  FULLTEXT KEY `search_fields` (`cmt_text`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_cmts_media` (
  `cmt_id` int(11) NOT NULL AUTO_INCREMENT,
  `cmt_parent_id` int(11) NOT NULL DEFAULT 0,
  `cmt_vparent_id` int(11) NOT NULL DEFAULT 0,
  `cmt_object_id` int(11) NOT NULL DEFAULT 0,
  `cmt_author_id` int(11) NOT NULL DEFAULT 0,
  `cmt_level` int(11) NOT NULL DEFAULT 0,
  `cmt_text` text NOT NULL,
  `cmt_mood` tinyint(4) NOT NULL DEFAULT 0,
  `cmt_rate` int(11) NOT NULL DEFAULT 0,
  `cmt_rate_count` int(11) NOT NULL DEFAULT 0,
  `cmt_time` int(11) unsigned NOT NULL DEFAULT 0,
  `cmt_replies` int(11) NOT NULL DEFAULT 0,
  `cmt_pinned` int(11) NOT NULL DEFAULT 0,
  `cmt_cf` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`cmt_id`),
  KEY `cmt_object_id` (`cmt_object_id`,`cmt_parent_id`),
  FULLTEXT KEY `search_fields` (`cmt_text`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_votes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `count` int(11) NOT NULL DEFAULT 0,
  `sum` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_votes_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `author_id` int(11) NOT NULL DEFAULT 0,
  `author_nip` int(11) unsigned NOT NULL DEFAULT 0,
  `value` tinyint(4) NOT NULL DEFAULT 0,
  `date` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`,`author_nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_votes_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `count` int(11) NOT NULL DEFAULT 0,
  `sum` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_votes_media_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `author_id` int(11) NOT NULL DEFAULT 0,
  `author_nip` int(11) unsigned NOT NULL DEFAULT 0,
  `value` tinyint(4) NOT NULL DEFAULT 0,
  `date` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`,`author_nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_reactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `reaction` varchar(32) NOT NULL DEFAULT \'\',
  `count` int(11) NOT NULL DEFAULT 0,
  `sum` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reaction` (`object_id`,`reaction`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_reactions_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `author_id` int(11) NOT NULL DEFAULT 0,
  `author_nip` int(11) unsigned NOT NULL DEFAULT 0,
  `reaction` varchar(32) NOT NULL DEFAULT \'\',
  `value` tinyint(4) NOT NULL DEFAULT 0,
  `date` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`,`author_nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_views_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `viewer_id` int(11) NOT NULL DEFAULT 0,
  `viewer_nip` int(11) unsigned NOT NULL DEFAULT 0,
  `date` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `id` (`object_id`,`viewer_id`,`viewer_nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_views_media_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `viewer_id` int(11) NOT NULL DEFAULT 0,
  `viewer_nip` int(11) unsigned NOT NULL DEFAULT 0,
  `date` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `id` (`object_id`,`viewer_id`,`viewer_nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_meta_keywords` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(10) unsigned NOT NULL,
  `keyword` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `object_id` (`object_id`),
  KEY `keyword` (`keyword`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_meta_keywords_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(10) unsigned NOT NULL,
  `keyword` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `object_id` (`object_id`),
  KEY `keyword` (`keyword`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_meta_keywords_media_camera` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(10) unsigned NOT NULL,
  `keyword` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `object_id` (`object_id`),
  KEY `keyword` (`keyword`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_meta_locations` (
  `object_id` int(10) unsigned NOT NULL,
  `lat` double NOT NULL,
  `lng` double NOT NULL,
  `country` varchar(2) NOT NULL,
  `state` varchar(255) NOT NULL,
  `city` varchar(255) NOT NULL,
  `zip` varchar(255) NOT NULL,
  `street` varchar(255) NOT NULL,
  `street_number` varchar(255) NOT NULL,
  PRIMARY KEY (`object_id`),
  KEY `country_state_city` (`country`,`state`(8),`city`(8))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_meta_mentions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(10) unsigned NOT NULL,
  `profile_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `object_id` (`object_id`),
  KEY `profile_id` (`profile_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `count` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_reports_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `author_id` int(11) NOT NULL DEFAULT 0,
  `author_nip` int(11) unsigned NOT NULL DEFAULT 0,
  `type` varchar(32) NOT NULL DEFAULT \'\',
  `text` text NOT NULL DEFAULT \'\',
  `date` int(11) NOT NULL DEFAULT 0,
  `checked_by` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `report` (`object_id`,`author_nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_reports_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `count` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_reports_media_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `author_id` int(11) NOT NULL DEFAULT 0,
  `author_nip` int(11) unsigned NOT NULL DEFAULT 0,
  `type` varchar(32) NOT NULL DEFAULT \'\',
  `text` text NOT NULL DEFAULT \'\',
  `date` int(11) NOT NULL DEFAULT 0,
  `checked_by` int(11) NOT NULL DEFAULT 0,
  `status` tinyint(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `report` (`object_id`,`author_nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_favorites_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `author_id` int(11) NOT NULL DEFAULT 0,
  `list_id` int(11) NOT NULL DEFAULT 0,
  `date` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `id` (`object_id`,`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_fav_media_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `author_id` int(11) NOT NULL DEFAULT 0,
  `date` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `id` (`object_id`,`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_favorites_lists` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `author_id` int(11) NOT NULL DEFAULT 0,
  `date` int(11) NOT NULL DEFAULT 0,
  `allow_view_favorite_list_to` varchar(16) NOT NULL DEFAULT \'3\',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_scores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `count_up` int(11) NOT NULL DEFAULT 0,
  `count_down` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_scores_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `author_id` int(11) NOT NULL DEFAULT 0,
  `author_nip` int(11) unsigned NOT NULL DEFAULT 0,
  `type` varchar(8) NOT NULL DEFAULT \'\',
  `date` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`,`author_nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_scores_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `count_up` int(11) NOT NULL DEFAULT 0,
  `count_down` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_podcasts_scores_media_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL DEFAULT 0,
  `author_id` int(11) NOT NULL DEFAULT 0,
  `author_nip` int(11) unsigned NOT NULL DEFAULT 0,
  `type` varchar(8) NOT NULL DEFAULT \'\',
  `date` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`,`author_nip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');

BxDolMigrationsHelper::sql(<<<'SQL'
INSERT INTO `sys_objects_storage` (`object`, `engine`, `params`, `token_life`, `cache_control`, `levels`, `table_files`, `ext_mode`, `ext_allow`, `ext_deny`, `quota_size`, `current_size`, `quota_number`, `current_number`, `max_file_size`, `ts`) SELECT 'bx_podcasts_files', 'Local', '', '360', '2592000', '3', 'bx_podcasts_files', 'allow-deny', '{image},{video},{audio}', '', '0', '0', '0', '0', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_storage` WHERE `object` = 'bx_podcasts_files');
INSERT INTO `sys_objects_storage` (`object`, `engine`, `params`, `token_life`, `cache_control`, `levels`, `table_files`, `ext_mode`, `ext_allow`, `ext_deny`, `quota_size`, `current_size`, `quota_number`, `current_number`, `max_file_size`, `ts`) SELECT 'bx_podcasts_photos_resized', 'Local', '', '360', '2592000', '3', 'bx_podcasts_photos_resized', 'allow-deny', '{image},{video},{audio}', '', '0', '0', '0', '0', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_storage` WHERE `object` = 'bx_podcasts_photos_resized');
INSERT INTO `sys_objects_storage` (`object`, `engine`, `params`, `token_life`, `cache_control`, `levels`, `table_files`, `ext_mode`, `ext_allow`, `ext_deny`, `quota_size`, `current_size`, `quota_number`, `current_number`, `max_file_size`, `ts`) SELECT 'bx_podcasts_sounds_resized', 'Local', '', '360', '2592000', '3', 'bx_podcasts_sounds_resized', 'allow-deny', '{audio}', '', '0', '0', '0', '0', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_storage` WHERE `object` = 'bx_podcasts_sounds_resized');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_preview', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:\"object\";s:17:\"bx_podcasts_files\";}', 'no', '1', '2592000', '0', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_preview');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_browse', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:\"object\";s:17:\"bx_podcasts_files\";}', 'no', '1', '2592000', '0', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_browse');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_big', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:\"object\";s:17:\"bx_podcasts_files\";}', 'no', '1', '2592000', '0', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_big');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_video_poster_browse', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:\"object\";s:17:\"bx_podcasts_files\";}', 'no', '0', '0', '0', 'BxDolTranscoderVideo', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_video_poster_browse');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_video_poster_preview', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:\"object\";s:17:\"bx_podcasts_files\";}', 'no', '0', '0', '0', 'BxDolTranscoderVideo', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_video_poster_preview');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_video_poster_big', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:\"object\";s:17:\"bx_podcasts_files\";}', 'no', '0', '0', '0', 'BxDolTranscoderVideo', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_video_poster_big');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_video_mp4', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:\"object\";s:17:\"bx_podcasts_files\";}', 'no', '0', '0', '0', 'BxDolTranscoderVideo', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_video_mp4');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_video_mp4_hd', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:\"object\";s:17:\"bx_podcasts_files\";}', 'no', '0', '0', '0', 'BxDolTranscoderVideo', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_video_mp4_hd');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_sounds_mp3', 'bx_podcasts_sounds_resized', 'Storage', 'a:1:{s:6:\"object\";s:17:\"bx_podcasts_files\";}', 'no', '0', '0', '0', 'BxDolTranscoderAudio', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_sounds_mp3');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_proxy_preview', 'bx_podcasts_photos_resized', 'Proxy', 'a:4:{s:6:\"object\";s:17:\"bx_podcasts_files\";s:5:\"image\";s:19:\"bx_podcasts_preview\";s:12:\"video_poster\";s:32:\"bx_podcasts_video_poster_preview\";s:5:\"video\";a:4:{i:0;s:21:\"bx_podcasts_video_mp4\";i:1;s:24:\"bx_podcasts_video_mp4_hd\";i:2;s:31:\"bx_podcasts_video_poster_browse\";i:3;s:28:\"bx_podcasts_video_poster_big\";}}', 'no', '0', '0', '0', 'BxDolTranscoderProxy', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_proxy_preview');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_proxy_browse', 'bx_podcasts_photos_resized', 'Proxy', 'a:4:{s:6:\"object\";s:17:\"bx_podcasts_files\";s:5:\"image\";s:18:\"bx_podcasts_browse\";s:12:\"video_poster\";s:31:\"bx_podcasts_video_poster_browse\";s:5:\"video\";a:2:{i:0;s:21:\"bx_podcasts_video_mp4\";i:1;s:24:\"bx_podcasts_video_mp4_hd\";}}', 'no', '0', '0', '0', 'BxDolTranscoderProxy', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_proxy_browse');
INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_proxy_cover', 'bx_podcasts_photos_resized', 'Proxy', 'a:4:{s:6:\"object\";s:17:\"bx_podcasts_files\";s:5:\"image\";s:15:\"bx_podcasts_big\";s:12:\"video_poster\";s:28:\"bx_podcasts_video_poster_big\";s:5:\"video\";a:2:{i:0;s:21:\"bx_podcasts_video_mp4\";i:1;s:24:\"bx_podcasts_video_mp4_hd\";}}', 'no', '0', '0', '0', 'BxDolTranscoderProxy', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_proxy_cover');
INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) SELECT 'bx_podcasts_preview', 'Resize', 'a:3:{s:1:\"w\";s:3:\"300\";s:1:\"h\";s:3:\"300\";s:13:\"square_resize\";s:1:\"1\";}', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_podcasts_preview' AND `filter` = 'Resize' AND `filter_params` = 'a:3:{s:1:\"w\";s:3:\"300\";s:1:\"h\";s:3:\"300\";s:13:\"square_resize\";s:1:\"1\";}' AND `order` = '0');
INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) SELECT 'bx_podcasts_browse', 'Resize', 'a:1:{s:1:\"h\";s:3:\"180\";}', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_podcasts_browse' AND `filter` = 'Resize' AND `filter_params` = 'a:1:{s:1:\"h\";s:3:\"180\";}' AND `order` = '0');
INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) SELECT 'bx_podcasts_big', 'Resize', 'a:2:{s:1:\"w\";s:4:\"1280\";s:1:\"h\";s:4:\"1280\";}', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_podcasts_big' AND `filter` = 'Resize' AND `filter_params` = 'a:2:{s:1:\"w\";s:4:\"1280\";s:1:\"h\";s:4:\"1280\";}' AND `order` = '0');
INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) SELECT 'bx_podcasts_video_poster_browse', 'Poster', 'a:2:{s:1:\"h\";s:3:\"180\";s:10:\"force_type\";s:3:\"jpg\";}', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_podcasts_video_poster_browse' AND `filter` = 'Poster' AND `filter_params` = 'a:2:{s:1:\"h\";s:3:\"180\";s:10:\"force_type\";s:3:\"jpg\";}' AND `order` = '0');
INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) SELECT 'bx_podcasts_video_poster_preview', 'Poster', 'a:2:{s:1:\"h\";s:3:\"480\";s:10:\"force_type\";s:3:\"jpg\";}', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_podcasts_video_poster_preview' AND `filter` = 'Poster' AND `filter_params` = 'a:2:{s:1:\"h\";s:3:\"480\";s:10:\"force_type\";s:3:\"jpg\";}' AND `order` = '0');
INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) SELECT 'bx_podcasts_video_poster_preview', 'Resize', 'a:3:{s:1:\"w\";s:3:\"300\";s:1:\"h\";s:3:\"300\";s:13:\"square_resize\";s:1:\"1\";}', '10' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_podcasts_video_poster_preview' AND `filter` = 'Resize' AND `filter_params` = 'a:3:{s:1:\"w\";s:3:\"300\";s:1:\"h\";s:3:\"300\";s:13:\"square_resize\";s:1:\"1\";}' AND `order` = '10');
INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) SELECT 'bx_podcasts_video_poster_big', 'Poster', 'a:2:{s:1:\"h\";s:3:\"480\";s:10:\"force_type\";s:3:\"jpg\";}', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_podcasts_video_poster_big' AND `filter` = 'Poster' AND `filter_params` = 'a:2:{s:1:\"h\";s:3:\"480\";s:10:\"force_type\";s:3:\"jpg\";}' AND `order` = '0');
INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) SELECT 'bx_podcasts_video_mp4', 'Mp4', 'a:2:{s:1:\"h\";s:3:\"480\";s:10:\"force_type\";s:3:\"mp4\";}', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_podcasts_video_mp4' AND `filter` = 'Mp4' AND `filter_params` = 'a:2:{s:1:\"h\";s:3:\"480\";s:10:\"force_type\";s:3:\"mp4\";}' AND `order` = '0');
INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) SELECT 'bx_podcasts_video_mp4_hd', 'Mp4', 'a:3:{s:1:\"h\";s:3:\"720\";s:13:\"video_bitrate\";s:4:\"1536\";s:10:\"force_type\";s:3:\"mp4\";}', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_podcasts_video_mp4_hd' AND `filter` = 'Mp4' AND `filter_params` = 'a:3:{s:1:\"h\";s:3:\"720\";s:13:\"video_bitrate\";s:4:\"1536\";s:10:\"force_type\";s:3:\"mp4\";}' AND `order` = '0');
INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) SELECT 'bx_podcasts_sounds_mp3', 'Mp3', 'a:0:{}', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_podcasts_sounds_mp3' AND `filter` = 'Mp3' AND `filter_params` = 'a:0:{}' AND `order` = '0');
INSERT INTO `sys_objects_form` (`object`, `module`, `title`, `action`, `form_attrs`, `submit_name`, `table`, `key`, `uri`, `uri_title`, `params`, `deletable`, `active`, `parent_form`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts', 'bx_podcasts', '_bx_podcasts_form_entry', '', 'a:1:{s:7:\"enctype\";s:19:\"multipart/form-data\";}', 'do_submit', 'bx_podcasts_podcasts', 'id', '', '', '', '0', '1', '', 'BxPodcastsFormEntry', 'modules/boonex/podcasts/classes/BxPodcastsFormEntry.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_form` WHERE `object` = 'bx_podcasts');
INSERT INTO `sys_objects_form` (`object`, `module`, `title`, `action`, `form_attrs`, `submit_name`, `table`, `key`, `uri`, `uri_title`, `params`, `deletable`, `active`, `parent_form`, `override_class_name`, `override_class_file`) SELECT 'bx_podcasts_media', 'bx_podcasts', '_bx_podcasts_form_media', '', 'a:1:{s:7:\"enctype\";s:19:\"multipart/form-data\";}', 'do_submit', 'bx_podcasts_files2podcasts', 'id', '', '', '', '0', '1', '', 'BxPodcastsFormMedia', 'modules/boonex/podcasts/classes/BxPodcastsFormMedia.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_form` WHERE `object` = 'bx_podcasts_media');
INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`, `label_style`) SELECT 'bx_podcasts_entry_add', 'bx_podcasts', 'bx_podcasts', '_bx_podcasts_form_entry_display_add', '0', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_displays` WHERE `display_name` = 'bx_podcasts_entry_add' AND `object` = 'bx_podcasts');
INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`, `label_style`) SELECT 'bx_podcasts_entry_edit', 'bx_podcasts', 'bx_podcasts', '_bx_podcasts_form_entry_display_edit', '0', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_displays` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `object` = 'bx_podcasts');
INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`, `label_style`) SELECT 'bx_podcasts_entry_add_images', 'bx_podcasts', 'bx_podcasts', '_bx_podcasts_form_entry_display_add_images', '0', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_displays` WHERE `display_name` = 'bx_podcasts_entry_add_images' AND `object` = 'bx_podcasts');
INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`, `label_style`) SELECT 'bx_podcasts_entry_delete', 'bx_podcasts', 'bx_podcasts', '_bx_podcasts_form_entry_display_delete', '0', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_displays` WHERE `display_name` = 'bx_podcasts_entry_delete' AND `object` = 'bx_podcasts');
INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`, `label_style`) SELECT 'bx_podcasts_entry_view', 'bx_podcasts', 'bx_podcasts', '_bx_podcasts_form_entry_display_view', '1', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_displays` WHERE `display_name` = 'bx_podcasts_entry_view' AND `object` = 'bx_podcasts');
INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`, `label_style`) SELECT 'bx_podcasts_media_edit', 'bx_podcasts', 'bx_podcasts_media', '_bx_podcasts_form_media_display_edit', '0', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_displays` WHERE `display_name` = 'bx_podcasts_media_edit' AND `object` = 'bx_podcasts_media');
INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`, `label_style`) SELECT 'bx_podcasts_media_move', 'bx_podcasts', 'bx_podcasts_media', '_bx_podcasts_form_media_display_move', '0', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_displays` WHERE `display_name` = 'bx_podcasts_media_move' AND `object` = 'bx_podcasts_media');
INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`, `label_style`) SELECT 'bx_podcasts_media_delete', 'bx_podcasts', 'bx_podcasts_media', '_bx_podcasts_form_media_display_delete', '0', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_displays` WHERE `display_name` = 'bx_podcasts_media_delete' AND `object` = 'bx_podcasts_media');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'delete_confirm', '1', '', '0', 'checkbox', '_bx_podcasts_form_entry_input_sys_delete_confirm', '_bx_podcasts_form_entry_input_delete_confirm', '_bx_podcasts_form_entry_input_delete_confirm_info', '', '', '', '1', '0', '0', '0', '0', '', '', '', '', '', 'Avail', '', '_bx_podcasts_form_entry_input_delete_confirm_error', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'delete_confirm');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'do_submit', '_bx_podcasts_form_entry_input_do_submit', '', '0', 'submit', '_bx_podcasts_form_entry_input_sys_do_submit', '', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'do_submit');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'do_cancel', '_sys_form_input_cancel', '', '0', 'button', '_sys_form_input_sys_cancel', '', '', '', '', '', '0', '0', '0', '0', '0', '', '', 'a:2:{s:7:\"onclick\";s:41:\"window.open(\'{edit_cancel_url}\', \'_self\')\";s:5:\"class\";s:22:\"bx-def-margin-sec-left\";}', '', '', '', '', '', '', '', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'do_cancel');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'controls', '', 'do_submit,do_cancel', '0', 'input_set', '_sys_form_input_sys_controls', '', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'controls');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'title', '', '', '0', 'text', '_bx_podcasts_form_entry_input_sys_title', '_bx_podcasts_form_entry_input_title', '', '', '', '', '1', '0', '0', '0', '0', '', '', '', '', '', 'Length', 'a:2:{s:3:\"min\";i:3;s:3:\"max\";i:160;}', '_bx_podcasts_form_entry_input_title_err', 'Xss', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'title');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'text', '', '', '0', 'textarea', '_bx_podcasts_form_entry_input_sys_text', '_bx_podcasts_form_entry_input_text', '', '', '', '', '0', '0', '0', '2', '0', '', '', '', '', '', '', '', '', 'XssHtml', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'text');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'pictures', 'a:2:{i:0;s:17:\"bx_podcasts_html5\";i:1;s:24:\"bx_podcasts_record_video\";}', 'a:2:{s:17:\"bx_podcasts_html5\";s:25:\"_sys_uploader_html5_title\";s:24:\"bx_podcasts_record_video\";s:32:\"_sys_uploader_record_video_title\";}', '0', 'files', '_bx_podcasts_form_entry_input_sys_pictures', '_bx_podcasts_form_entry_input_pictures', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'pictures');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'cf', '1', '#!sys_content_filter', '0', 'select', '_sys_form_entry_input_sys_cf', '_sys_form_entry_input_cf', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Int', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'cf');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'allow_view_to', '', '', '0', 'custom', '_bx_podcasts_form_entry_input_sys_allow_view_to', '_bx_podcasts_form_entry_input_allow_view_to', '', '', '', '', '1', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'allow_view_to');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'location', '', '', '0', 'location', '_sys_form_input_sys_location', '_sys_form_input_location', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'location');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'added', '', '', '0', 'datetime', '_bx_podcasts_form_entry_input_sys_date_added', '_bx_podcasts_form_entry_input_date_added', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'added');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'changed', '', '', '0', 'datetime', '_bx_podcasts_form_entry_input_sys_date_changed', '_bx_podcasts_form_entry_input_date_changed', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'changed');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'labels', '', '', '0', 'custom', '_sys_form_input_sys_labels', '_sys_form_input_labels', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'labels');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'subtitle', '', '', '0', 'text', '_bx_podcasts_form_entry_input_sys_subtitle', '_bx_podcasts_form_entry_input_subtitle', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Xss', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'subtitle');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'category', '', '#!bx_podcasts_cats', '0', 'select', '_bx_podcasts_form_entry_input_sys_category', '_bx_podcasts_form_entry_input_category', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Xss', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'category');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'type', '1', '#!bx_podcasts_types', '0', 'select', '_bx_podcasts_form_entry_input_sys_type', '_bx_podcasts_form_entry_input_type', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Xss', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'type');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'owner', '', '', '0', 'block_header', '_bx_podcasts_form_entry_input_sys_owner', '_bx_podcasts_form_entry_input_owner', '', '', '', '', '0', '0', '1', '0', '0', '', '', '', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'owner');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'owner_end', '', '', '0', 'block_end', '', '', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'owner_end');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'privacy', '', '', '0', 'block_header', '_bx_podcasts_form_entry_input_sys_privacy', '_bx_podcasts_form_entry_input_privacy', '', '', '', '', '0', '0', '1', '0', '0', '', '', '', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'privacy');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'privacy_end', '', '', '0', 'block_end', '', '', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'privacy_end');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'owner_name', '', '', '0', 'text', '_bx_podcasts_form_entry_input_sys_owner_name', '_bx_podcasts_form_entry_input_owner_name', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Xss', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'owner_name');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'owner_email', '', '', '0', 'text', '_bx_podcasts_form_entry_input_sys_owner_email', '_bx_podcasts_form_entry_input_owner_email', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Xss', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'owner_email');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'copyright', '', '', '0', 'text', '_bx_podcasts_form_entry_input_sys_copyright', '_bx_podcasts_form_entry_input_copyright', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Xss', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'copyright');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts', 'bx_podcasts', 'link', '', '', '0', 'text', '_bx_podcasts_form_entry_input_sys_link', '_bx_podcasts_form_entry_input_link', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Xss', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts' AND `name` = 'link');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'delete_confirm', '1', '', '0', 'checkbox', '_bx_podcasts_form_media_input_sys_delete_confirm', '_bx_podcasts_form_media_input_delete_confirm', '_bx_podcasts_form_media_input_delete_confirm_info', '', '', '', '1', '0', '0', '0', '0', '', '', '', '', '', 'Avail', '', '_bx_podcasts_form_media_input_delete_confirm_error', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts_media' AND `name` = 'delete_confirm');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'title', '', '', '0', 'text', '_bx_podcasts_form_media_input_sys_title', '_bx_podcasts_form_media_input_title', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Xss', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts_media' AND `name` = 'title');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'content_id', '', '', '0', 'select', '_bx_podcasts_form_media_input_sys_content_id', '_bx_podcasts_form_media_input_content_id', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Int', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts_media' AND `name` = 'content_id');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'controls', '', 'do_submit,do_cancel', '0', 'input_set', '', '', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts_media' AND `name` = 'controls');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'do_submit', '_bx_podcasts_form_media_input_do_submit', '', '0', 'submit', '_bx_podcasts_form_media_input_sys_do_submit', '', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', '', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts_media' AND `name` = 'do_submit');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'do_cancel', '_bx_podcasts_form_media_input_do_cancel', '', '0', 'button', '_bx_podcasts_form_media_input_sys_do_cancel', '', '', '', '', '', '0', '0', '0', '0', '0', '', '', 'a:2:{s:7:\"onclick\";s:45:\"$(\'.bx-popup-applied:visible\').dolPopupHide()\";s:5:\"class\";s:22:\"bx-def-margin-sec-left\";}', '', '', '', '', '', '', '', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts_media' AND `name` = 'do_cancel');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'season', '0', '', '0', 'text', '_bx_podcasts_form_media_input_sys_season', '_bx_podcasts_form_media_input_season', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Int', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts_media' AND `name` = 'season');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'episode', '0', '', '0', 'text', '_bx_podcasts_form_media_input_sys_episode', '_bx_podcasts_form_media_input_episode', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Int', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts_media' AND `name` = 'episode');
INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `help`, `area_label`, `icon`, `required`, `unique`, `collapsed`, `html`, `privacy`, `privacy_default`, `rateable`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'published', '', '', '0', 'datetime', '_bx_podcasts_form_media_input_sys_published', '_bx_podcasts_form_media_input_published', '', '', '', '', '0', '0', '0', '0', '0', '', '', '', '', '', '', '', '', 'Int', '', '1', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_podcasts_media' AND `name` = 'published');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'delete_confirm', '2147483647', '0', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'delete_confirm');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'title', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'title');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'subtitle', '2147483647', '1', '3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'subtitle');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'type', '2147483647', '1', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'type');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'category', '2147483647', '1', '5' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'category');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'text', '2147483647', '1', '6' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'text');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'pictures', '2147483647', '1', '7' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'pictures');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'owner', '2147483647', '1', '8' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'owner');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'owner_name', '2147483647', '1', '9' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'owner_name');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'owner_email', '2147483647', '1', '10' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'owner_email');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'copyright', '2147483647', '1', '11' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'copyright');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'link', '2147483647', '1', '12' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'link');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'owner_end', '2147483647', '1', '13' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'owner_end');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'privacy', '2147483647', '1', '14' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'privacy');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'allow_view_to', '2147483647', '1', '15' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'allow_view_to');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'cf', '2147483647', '1', '16' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'cf');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'privacy_end', '2147483647', '1', '17' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'privacy_end');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'location', '2147483647', '1', '18' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'location');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add', 'do_submit', '2147483647', '1', '19' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add' AND `input_name` = 'do_submit');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'delete_confirm', '2147483647', '0', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'delete_confirm');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'title', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'title');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'subtitle', '2147483647', '1', '3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'subtitle');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'type', '2147483647', '1', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'type');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'category', '2147483647', '1', '5' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'category');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'text', '2147483647', '1', '6' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'text');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'pictures', '2147483647', '1', '7' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'pictures');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'owner', '2147483647', '1', '8' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'owner');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'owner_name', '2147483647', '1', '9' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'owner_name');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'owner_email', '2147483647', '1', '10' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'owner_email');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'copyright', '2147483647', '1', '11' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'copyright');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'link', '2147483647', '1', '12' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'link');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'owner_end', '2147483647', '1', '13' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'owner_end');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'privacy', '2147483647', '1', '14' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'privacy');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'allow_view_to', '2147483647', '1', '15' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'allow_view_to');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'cf', '2147483647', '1', '16' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'cf');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'privacy_end', '2147483647', '1', '17' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'privacy_end');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'location', '2147483647', '1', '18' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'location');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'controls', '2147483647', '1', '19' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'controls');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'do_submit', '2147483647', '1', '20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'do_submit');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_edit', 'do_cancel', '2147483647', '1', '21' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_edit' AND `input_name` = 'do_cancel');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add_images', 'delete_confirm', '2147483647', '0', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add_images' AND `input_name` = 'delete_confirm');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add_images', 'title', '2147483647', '0', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add_images' AND `input_name` = 'title');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add_images', 'text', '2147483647', '0', '3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add_images' AND `input_name` = 'text');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add_images', 'allow_view_to', '2147483647', '0', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add_images' AND `input_name` = 'allow_view_to');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add_images', 'location', '2147483647', '0', '5' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add_images' AND `input_name` = 'location');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add_images', 'pictures', '2147483647', '1', '6' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add_images' AND `input_name` = 'pictures');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_add_images', 'do_submit', '2147483647', '1', '7' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_add_images' AND `input_name` = 'do_submit');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'delete_confirm', '2147483647', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'delete_confirm');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'allow_view_to', '2147483647', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'allow_view_to');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'do_submit', '2147483647', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'do_submit');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'text', '2147483647', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'text');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'title', '2147483647', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'title');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'pictures', '2147483647', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'pictures');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'subtitle', '2147483647', '1', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'subtitle');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'type', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'type');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'category', '2147483647', '1', '3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'category');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'owner_name', '2147483647', '1', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'owner_name');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'owner_email', '2147483647', '1', '5' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'owner_email');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'copyright', '2147483647', '1', '6' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'copyright');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'link', '2147483647', '1', '7' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'link');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'added', '2147483647', '1', '8' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'added');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_view', 'changed', '2147483647', '1', '9' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_view' AND `input_name` = 'changed');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_delete', 'delete_confirm', '2147483647', '1', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_delete' AND `input_name` = 'delete_confirm');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_delete', 'do_submit', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_delete' AND `input_name` = 'do_submit');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_delete', 'allow_view_to', '2147483647', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_delete' AND `input_name` = 'allow_view_to');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_delete', 'pictures', '2147483647', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_delete' AND `input_name` = 'pictures');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_delete', 'text', '2147483647', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_delete' AND `input_name` = 'text');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_entry_delete', 'title', '2147483647', '0', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_entry_delete' AND `input_name` = 'title');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_edit', 'title', '2147483647', '1', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_edit' AND `input_name` = 'title');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_edit', 'controls', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_edit' AND `input_name` = 'controls');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_edit', 'do_submit', '2147483647', '1', '3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_edit' AND `input_name` = 'do_submit');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_edit', 'do_cancel', '2147483647', '1', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_edit' AND `input_name` = 'do_cancel');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_move', 'content_id', '2147483647', '1', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_move' AND `input_name` = 'content_id');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_move', 'controls', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_move' AND `input_name` = 'controls');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_move', 'do_submit', '2147483647', '1', '3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_move' AND `input_name` = 'do_submit');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_move', 'do_cancel', '2147483647', '1', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_move' AND `input_name` = 'do_cancel');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_delete', 'delete_confirm', '2147483647', '1', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_delete' AND `input_name` = 'delete_confirm');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_delete', 'controls', '2147483647', '1', '2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_delete' AND `input_name` = 'controls');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_delete', 'do_submit', '2147483647', '1', '3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_delete' AND `input_name` = 'do_submit');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_delete', 'do_cancel', '2147483647', '1', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_delete' AND `input_name` = 'do_cancel');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_edit', 'season', '2147483647', '1', '5' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_edit' AND `input_name` = 'season');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_edit', 'episode', '2147483647', '1', '6' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_edit' AND `input_name` = 'episode');
INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT 'bx_podcasts_media_edit', 'published', '2147483647', '1', '7' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_podcasts_media_edit' AND `input_name` = 'published');
INSERT INTO `sys_form_pre_lists` (`module`, `key`, `title`, `use_for_sets`, `extendable`) SELECT 'bx_podcasts', 'bx_podcasts_cats', '_bx_podcasts_pre_lists_cats', '0', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_lists` WHERE `key` = 'bx_podcasts_cats');
INSERT INTO `sys_form_pre_lists` (`module`, `key`, `title`, `use_for_sets`, `extendable`) SELECT 'bx_podcasts', 'bx_podcasts_types', '_bx_podcasts_pre_lists_types', '0', '1' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_lists` WHERE `key` = 'bx_podcasts_types');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '', '0', '_sys_please_select', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '' AND `Order` = '0' AND `LKey` = '_sys_please_select' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '1', '1', '_bx_podcasts_cat_Arts', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '1' AND `Order` = '1' AND `LKey` = '_bx_podcasts_cat_Arts' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '2', '2', '_bx_podcasts_cat_Business', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '2' AND `Order` = '2' AND `LKey` = '_bx_podcasts_cat_Business' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '3', '3', '_bx_podcasts_cat_Comedy', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '3' AND `Order` = '3' AND `LKey` = '_bx_podcasts_cat_Comedy' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '4', '4', '_bx_podcasts_cat_Education', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '4' AND `Order` = '4' AND `LKey` = '_bx_podcasts_cat_Education' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '5', '5', '_bx_podcasts_cat_Fiction', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '5' AND `Order` = '5' AND `LKey` = '_bx_podcasts_cat_Fiction' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '6', '6', '_bx_podcasts_cat_Government', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '6' AND `Order` = '6' AND `LKey` = '_bx_podcasts_cat_Government' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '7', '7', '_bx_podcasts_cat_History', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '7' AND `Order` = '7' AND `LKey` = '_bx_podcasts_cat_History' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '8', '8', '_bx_podcasts_cat_Health_Fitness', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '8' AND `Order` = '8' AND `LKey` = '_bx_podcasts_cat_Health_Fitness' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '9', '9', '_bx_podcasts_cat_Kids_Family', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '9' AND `Order` = '9' AND `LKey` = '_bx_podcasts_cat_Kids_Family' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '10', '10', '_bx_podcasts_cat_Leisure', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '10' AND `Order` = '10' AND `LKey` = '_bx_podcasts_cat_Leisure' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '11', '11', '_bx_podcasts_cat_Music', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '11' AND `Order` = '11' AND `LKey` = '_bx_podcasts_cat_Music' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '12', '12', '_bx_podcasts_cat_News', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '12' AND `Order` = '12' AND `LKey` = '_bx_podcasts_cat_News' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '13', '13', '_bx_podcasts_cat_Religion_Spirituality', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '13' AND `Order` = '13' AND `LKey` = '_bx_podcasts_cat_Religion_Spirituality' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '14', '14', '_bx_podcasts_cat_Science', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '14' AND `Order` = '14' AND `LKey` = '_bx_podcasts_cat_Science' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '15', '15', '_bx_podcasts_cat_Society_Culture', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '15' AND `Order` = '15' AND `LKey` = '_bx_podcasts_cat_Society_Culture' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '16', '16', '_bx_podcasts_cat_Sports', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '16' AND `Order` = '16' AND `LKey` = '_bx_podcasts_cat_Sports' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '17', '17', '_bx_podcasts_cat_Technology', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '17' AND `Order` = '17' AND `LKey` = '_bx_podcasts_cat_Technology' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '18', '18', '_bx_podcasts_cat_True_Crime', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '18' AND `Order` = '18' AND `LKey` = '_bx_podcasts_cat_True_Crime' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_cats', '19', '19', '_bx_podcasts_cat_TV_Film', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_cats' AND `Value` = '19' AND `Order` = '19' AND `LKey` = '_bx_podcasts_cat_TV_Film' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_types', '1', '1', '_bx_podcasts_type_episodic', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_types' AND `Value` = '1' AND `Order` = '1' AND `LKey` = '_bx_podcasts_type_episodic' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`, `Data`) SELECT 'bx_podcasts_types', '2', '2', '_bx_podcasts_type_serial', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_podcasts_types' AND `Value` = '2' AND `Order` = '2' AND `LKey` = '_bx_podcasts_type_serial' AND `LKey2` = '' AND `Data` = '');
INSERT INTO `sys_objects_cmts` (`Name`, `Module`, `Table`, `CharsPostMin`, `CharsPostMax`, `CharsDisplayMax`, `Html`, `PerView`, `PerViewReplies`, `BrowseType`, `IsBrowseSwitch`, `PostFormPosition`, `NumberOfLevels`, `IsDisplaySwitch`, `IsRatable`, `ViewingThreshold`, `IsOn`, `RootStylePrefix`, `BaseUrl`, `ObjectVote`, `ObjectReaction`, `ObjectScore`, `ObjectReport`, `TriggerTable`, `TriggerFieldId`, `TriggerFieldAuthor`, `TriggerFieldTitle`, `TriggerFieldComments`, `ClassName`, `ClassFile`) SELECT 'bx_podcasts', 'bx_podcasts', 'bx_podcasts_cmts', '1', '5000', '1000', '3', '5', '3', 'tail', '1', 'bottom', '1', '1', '1', '-3', '1', 'cmt', 'page.php?i=view-podcast&id={object_id}', '', '', '', '', 'bx_podcasts_podcasts', 'id', 'author', 'title', 'comments', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_cmts` WHERE `Name` = 'bx_podcasts' AND `Module` = 'bx_podcasts' AND `Table` = 'bx_podcasts_cmts' AND `CharsPostMin` = '1' AND `CharsPostMax` = '5000' AND `CharsDisplayMax` = '1000' AND `Html` = '3' AND `PerView` = '5' AND `PerViewReplies` = '3' AND `BrowseType` = 'tail' AND `IsBrowseSwitch` = '1' AND `PostFormPosition` = 'bottom' AND `NumberOfLevels` = '1' AND `IsDisplaySwitch` = '1' AND `IsRatable` = '1' AND `ViewingThreshold` = '-3' AND `IsOn` = '1' AND `RootStylePrefix` = 'cmt' AND `BaseUrl` = 'page.php?i=view-podcast&id={object_id}' AND `ObjectVote` = '' AND `ObjectReaction` = '' AND `ObjectScore` = '' AND `ObjectReport` = '' AND `TriggerTable` = 'bx_podcasts_podcasts' AND `TriggerFieldId` = 'id' AND `TriggerFieldAuthor` = 'author' AND `TriggerFieldTitle` = 'title' AND `TriggerFieldComments` = 'comments' AND `ClassName` = '' AND `ClassFile` = '');
INSERT INTO `sys_objects_cmts` (`Name`, `Module`, `Table`, `CharsPostMin`, `CharsPostMax`, `CharsDisplayMax`, `Html`, `PerView`, `PerViewReplies`, `BrowseType`, `IsBrowseSwitch`, `PostFormPosition`, `NumberOfLevels`, `IsDisplaySwitch`, `IsRatable`, `ViewingThreshold`, `IsOn`, `RootStylePrefix`, `BaseUrl`, `ObjectVote`, `ObjectReaction`, `ObjectScore`, `ObjectReport`, `TriggerTable`, `TriggerFieldId`, `TriggerFieldAuthor`, `TriggerFieldTitle`, `TriggerFieldComments`, `ClassName`, `ClassFile`) SELECT 'bx_podcasts_notes', 'bx_podcasts', 'bx_podcasts_cmts_notes', '1', '5000', '1000', '0', '5', '3', 'tail', '1', 'bottom', '1', '1', '1', '-3', '1', 'cmt', 'page.php?i=view-post&id={object_id}', '', '', '', '', 'bx_podcasts_podcasts', 'id', 'author', 'title', '', 'BxTemplCmtsNotes', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_cmts` WHERE `Name` = 'bx_podcasts_notes' AND `Module` = 'bx_podcasts' AND `Table` = 'bx_podcasts_cmts_notes' AND `CharsPostMin` = '1' AND `CharsPostMax` = '5000' AND `CharsDisplayMax` = '1000' AND `Html` = '0' AND `PerView` = '5' AND `PerViewReplies` = '3' AND `BrowseType` = 'tail' AND `IsBrowseSwitch` = '1' AND `PostFormPosition` = 'bottom' AND `NumberOfLevels` = '1' AND `IsDisplaySwitch` = '1' AND `IsRatable` = '1' AND `ViewingThreshold` = '-3' AND `IsOn` = '1' AND `RootStylePrefix` = 'cmt' AND `BaseUrl` = 'page.php?i=view-post&id={object_id}' AND `ObjectVote` = '' AND `ObjectReaction` = '' AND `ObjectScore` = '' AND `ObjectReport` = '' AND `TriggerTable` = 'bx_podcasts_podcasts' AND `TriggerFieldId` = 'id' AND `TriggerFieldAuthor` = 'author' AND `TriggerFieldTitle` = 'title' AND `TriggerFieldComments` = '' AND `ClassName` = 'BxTemplCmtsNotes' AND `ClassFile` = '');
INSERT INTO `sys_objects_cmts` (`Name`, `Module`, `Table`, `CharsPostMin`, `CharsPostMax`, `CharsDisplayMax`, `Html`, `PerView`, `PerViewReplies`, `BrowseType`, `IsBrowseSwitch`, `PostFormPosition`, `NumberOfLevels`, `IsDisplaySwitch`, `IsRatable`, `ViewingThreshold`, `IsOn`, `RootStylePrefix`, `BaseUrl`, `ObjectVote`, `ObjectReaction`, `ObjectScore`, `ObjectReport`, `TriggerTable`, `TriggerFieldId`, `TriggerFieldAuthor`, `TriggerFieldTitle`, `TriggerFieldComments`, `ClassName`, `ClassFile`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'bx_podcasts_cmts_media', '1', '5000', '1000', '3', '5', '3', 'tail', '1', 'bottom', '1', '1', '1', '-3', '1', 'cmt', 'page.php?i=view-podcast-media&id={object_id}', '', '', '', '', 'bx_podcasts_files2podcasts', 'id', 'author', 'title', 'comments', 'BxPodcastsCmtsMedia', 'modules/boonex/podcasts/classes/BxPodcastsCmtsMedia.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_cmts` WHERE `Name` = 'bx_podcasts_media' AND `Module` = 'bx_podcasts' AND `Table` = 'bx_podcasts_cmts_media' AND `CharsPostMin` = '1' AND `CharsPostMax` = '5000' AND `CharsDisplayMax` = '1000' AND `Html` = '3' AND `PerView` = '5' AND `PerViewReplies` = '3' AND `BrowseType` = 'tail' AND `IsBrowseSwitch` = '1' AND `PostFormPosition` = 'bottom' AND `NumberOfLevels` = '1' AND `IsDisplaySwitch` = '1' AND `IsRatable` = '1' AND `ViewingThreshold` = '-3' AND `IsOn` = '1' AND `RootStylePrefix` = 'cmt' AND `BaseUrl` = 'page.php?i=view-podcast-media&id={object_id}' AND `ObjectVote` = '' AND `ObjectReaction` = '' AND `ObjectScore` = '' AND `ObjectReport` = '' AND `TriggerTable` = 'bx_podcasts_files2podcasts' AND `TriggerFieldId` = 'id' AND `TriggerFieldAuthor` = 'author' AND `TriggerFieldTitle` = 'title' AND `TriggerFieldComments` = 'comments' AND `ClassName` = 'BxPodcastsCmtsMedia' AND `ClassFile` = 'modules/boonex/podcasts/classes/BxPodcastsCmtsMedia.php');
INSERT INTO `sys_objects_vote` (`Name`, `Module`, `TableMain`, `TableTrack`, `PostTimeout`, `MinValue`, `MaxValue`, `Pruning`, `IsUndo`, `IsOn`, `TriggerTable`, `TriggerFieldId`, `TriggerFieldAuthor`, `TriggerFieldRate`, `TriggerFieldRateCount`, `ClassName`, `ClassFile`) SELECT 'bx_podcasts', 'bx_podcasts', 'bx_podcasts_votes', 'bx_podcasts_votes_track', '604800', '1', '1', '31536000', '0', '1', 'bx_podcasts_podcasts', 'id', 'author', 'rate', 'votes', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_vote` WHERE `Name` = 'bx_podcasts' AND `Module` = 'bx_podcasts' AND `TableMain` = 'bx_podcasts_votes' AND `TableTrack` = 'bx_podcasts_votes_track' AND `PostTimeout` = '604800' AND `MinValue` = '1' AND `MaxValue` = '1' AND `Pruning` = '31536000' AND `IsUndo` = '0' AND `IsOn` = '1' AND `TriggerTable` = 'bx_podcasts_podcasts' AND `TriggerFieldId` = 'id' AND `TriggerFieldAuthor` = 'author' AND `TriggerFieldRate` = 'rate' AND `TriggerFieldRateCount` = 'votes' AND `ClassName` = '' AND `ClassFile` = '');
INSERT INTO `sys_objects_vote` (`Name`, `Module`, `TableMain`, `TableTrack`, `PostTimeout`, `MinValue`, `MaxValue`, `Pruning`, `IsUndo`, `IsOn`, `TriggerTable`, `TriggerFieldId`, `TriggerFieldAuthor`, `TriggerFieldRate`, `TriggerFieldRateCount`, `ClassName`, `ClassFile`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'bx_podcasts_votes_media', 'bx_podcasts_votes_media_track', '604800', '1', '1', '31536000', '0', '1', 'bx_podcasts_files2podcasts', 'id', 'author', 'rate', 'votes', 'BxPodcastsVoteLikesMedia', 'modules/boonex/podcasts/classes/BxPodcastsVoteLikesMedia.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_vote` WHERE `Name` = 'bx_podcasts_media' AND `Module` = 'bx_podcasts' AND `TableMain` = 'bx_podcasts_votes_media' AND `TableTrack` = 'bx_podcasts_votes_media_track' AND `PostTimeout` = '604800' AND `MinValue` = '1' AND `MaxValue` = '1' AND `Pruning` = '31536000' AND `IsUndo` = '0' AND `IsOn` = '1' AND `TriggerTable` = 'bx_podcasts_files2podcasts' AND `TriggerFieldId` = 'id' AND `TriggerFieldAuthor` = 'author' AND `TriggerFieldRate` = 'rate' AND `TriggerFieldRateCount` = 'votes' AND `ClassName` = 'BxPodcastsVoteLikesMedia' AND `ClassFile` = 'modules/boonex/podcasts/classes/BxPodcastsVoteLikesMedia.php');
INSERT INTO `sys_objects_vote` (`Name`, `Module`, `TableMain`, `TableTrack`, `PostTimeout`, `MinValue`, `MaxValue`, `Pruning`, `IsUndo`, `IsOn`, `TriggerTable`, `TriggerFieldId`, `TriggerFieldAuthor`, `TriggerFieldRate`, `TriggerFieldRateCount`, `ClassName`, `ClassFile`) SELECT 'bx_podcasts_reactions', 'bx_podcasts', 'bx_podcasts_reactions', 'bx_podcasts_reactions_track', '604800', '1', '1', '31536000', '1', '1', 'bx_podcasts_podcasts', 'id', 'author', 'rrate', 'rvotes', 'BxTemplVoteReactions', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_vote` WHERE `Name` = 'bx_podcasts_reactions' AND `Module` = 'bx_podcasts' AND `TableMain` = 'bx_podcasts_reactions' AND `TableTrack` = 'bx_podcasts_reactions_track' AND `PostTimeout` = '604800' AND `MinValue` = '1' AND `MaxValue` = '1' AND `Pruning` = '31536000' AND `IsUndo` = '1' AND `IsOn` = '1' AND `TriggerTable` = 'bx_podcasts_podcasts' AND `TriggerFieldId` = 'id' AND `TriggerFieldAuthor` = 'author' AND `TriggerFieldRate` = 'rrate' AND `TriggerFieldRateCount` = 'rvotes' AND `ClassName` = 'BxTemplVoteReactions' AND `ClassFile` = '');
INSERT INTO `sys_objects_score` (`name`, `module`, `table_main`, `table_track`, `post_timeout`, `pruning`, `is_undo`, `is_on`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_score`, `trigger_field_cup`, `trigger_field_cdown`, `class_name`, `class_file`) SELECT 'bx_podcasts', 'bx_podcasts', 'bx_podcasts_scores', 'bx_podcasts_scores_track', '604800', '31536000', '0', '0', 'bx_podcasts_podcasts', 'id', 'author', 'score', 'sc_up', 'sc_down', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_score` WHERE `name` = 'bx_podcasts' AND `module` = 'bx_podcasts' AND `table_main` = 'bx_podcasts_scores' AND `table_track` = 'bx_podcasts_scores_track' AND `post_timeout` = '604800' AND `pruning` = '31536000' AND `is_undo` = '0' AND `is_on` = '0' AND `trigger_table` = 'bx_podcasts_podcasts' AND `trigger_field_id` = 'id' AND `trigger_field_author` = 'author' AND `trigger_field_score` = 'score' AND `trigger_field_cup` = 'sc_up' AND `trigger_field_cdown` = 'sc_down' AND `class_name` = '' AND `class_file` = '');
INSERT INTO `sys_objects_score` (`name`, `module`, `table_main`, `table_track`, `post_timeout`, `pruning`, `is_undo`, `is_on`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_score`, `trigger_field_cup`, `trigger_field_cdown`, `class_name`, `class_file`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'bx_podcasts_scores_media', 'bx_podcasts_scores_media_track', '604800', '31536000', '0', '0', 'bx_podcasts_files2podcasts', 'id', 'author', 'score', 'sc_up', 'sc_down', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_score` WHERE `name` = 'bx_podcasts_media' AND `module` = 'bx_podcasts' AND `table_main` = 'bx_podcasts_scores_media' AND `table_track` = 'bx_podcasts_scores_media_track' AND `post_timeout` = '604800' AND `pruning` = '31536000' AND `is_undo` = '0' AND `is_on` = '0' AND `trigger_table` = 'bx_podcasts_files2podcasts' AND `trigger_field_id` = 'id' AND `trigger_field_author` = 'author' AND `trigger_field_score` = 'score' AND `trigger_field_cup` = 'sc_up' AND `trigger_field_cdown` = 'sc_down' AND `class_name` = '' AND `class_file` = '');
INSERT INTO `sys_objects_report` (`name`, `module`, `table_main`, `table_track`, `pruning`, `is_on`, `base_url`, `object_comment`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) SELECT 'bx_podcasts', 'bx_podcasts', 'bx_podcasts_reports', 'bx_podcasts_reports_track', '31536000', '1', 'page.php?i=view-podcast&id={object_id}', 'bx_podcasts_notes', 'bx_podcasts_podcasts', 'id', 'author', 'reports', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_report` WHERE `name` = 'bx_podcasts' AND `module` = 'bx_podcasts' AND `table_main` = 'bx_podcasts_reports' AND `table_track` = 'bx_podcasts_reports_track' AND `pruning` = '31536000' AND `is_on` = '1' AND `base_url` = 'page.php?i=view-podcast&id={object_id}' AND `object_comment` = 'bx_podcasts_notes' AND `trigger_table` = 'bx_podcasts_podcasts' AND `trigger_field_id` = 'id' AND `trigger_field_author` = 'author' AND `trigger_field_count` = 'reports' AND `class_name` = '' AND `class_file` = '');
INSERT INTO `sys_objects_report` (`name`, `module`, `table_main`, `table_track`, `pruning`, `is_on`, `base_url`, `object_comment`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'bx_podcasts_reports_media', 'bx_podcasts_reports_media_track', '31536000', '1', 'page.php?i=view-podcast-media&id={object_id}', '', 'bx_podcasts_files2podcasts', 'id', 'author', 'reports', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_report` WHERE `name` = 'bx_podcasts_media' AND `module` = 'bx_podcasts' AND `table_main` = 'bx_podcasts_reports_media' AND `table_track` = 'bx_podcasts_reports_media_track' AND `pruning` = '31536000' AND `is_on` = '1' AND `base_url` = 'page.php?i=view-podcast-media&id={object_id}' AND `object_comment` = '' AND `trigger_table` = 'bx_podcasts_files2podcasts' AND `trigger_field_id` = 'id' AND `trigger_field_author` = 'author' AND `trigger_field_count` = 'reports' AND `class_name` = '' AND `class_file` = '');
INSERT INTO `sys_objects_view` (`name`, `module`, `table_track`, `period`, `pruning`, `is_on`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) SELECT 'bx_podcasts', 'bx_podcasts', 'bx_podcasts_views_track', '86400', '31536000', '1', 'bx_podcasts_podcasts', 'id', '', 'views', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_view` WHERE `name` = 'bx_podcasts' AND `module` = 'bx_podcasts' AND `table_track` = 'bx_podcasts_views_track' AND `period` = '86400' AND `pruning` = '31536000' AND `is_on` = '1' AND `trigger_table` = 'bx_podcasts_podcasts' AND `trigger_field_id` = 'id' AND `trigger_field_author` = '' AND `trigger_field_count` = 'views' AND `class_name` = '' AND `class_file` = '');
INSERT INTO `sys_objects_view` (`name`, `module`, `table_track`, `period`, `pruning`, `is_on`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) SELECT 'bx_podcasts_media', 'bx_podcasts', 'bx_podcasts_views_media_track', '86400', '31536000', '1', 'bx_podcasts_files2podcasts', 'id', 'author', 'views', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_view` WHERE `name` = 'bx_podcasts_media' AND `module` = 'bx_podcasts' AND `table_track` = 'bx_podcasts_views_media_track' AND `period` = '86400' AND `pruning` = '31536000' AND `is_on` = '1' AND `trigger_table` = 'bx_podcasts_files2podcasts' AND `trigger_field_id` = 'id' AND `trigger_field_author` = 'author' AND `trigger_field_count` = 'views' AND `class_name` = '' AND `class_file` = '');
INSERT INTO `sys_objects_favorite` (`name`, `table_track`, `table_lists`, `pruning`, `is_on`, `is_undo`, `is_public`, `base_url`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) SELECT 'bx_podcasts', 'bx_podcasts_favorites_track', 'bx_podcasts_favorites_lists', '31536000', '1', '1', '1', 'page.php?i=view-podcast&id={object_id}', 'bx_podcasts_podcasts', 'id', 'author', 'favorites', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_favorite` WHERE `name` = 'bx_podcasts' AND `table_track` = 'bx_podcasts_favorites_track' AND `table_lists` = 'bx_podcasts_favorites_lists' AND `pruning` = '31536000' AND `is_on` = '1' AND `is_undo` = '1' AND `is_public` = '1' AND `base_url` = 'page.php?i=view-podcast&id={object_id}' AND `trigger_table` = 'bx_podcasts_podcasts' AND `trigger_field_id` = 'id' AND `trigger_field_author` = 'author' AND `trigger_field_count` = 'favorites' AND `class_name` = '' AND `class_file` = '');
INSERT INTO `sys_objects_favorite` (`name`, `table_track`, `table_lists`, `pruning`, `is_on`, `is_undo`, `is_public`, `base_url`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) SELECT 'bx_podcasts_media', 'bx_podcasts_fav_media_track', '', '31536000', '1', '1', '1', 'page.php?i=view-podcast-media&id={object_id}', 'bx_podcasts_files2podcasts', 'id', 'author', 'favorites', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_favorite` WHERE `name` = 'bx_podcasts_media' AND `table_track` = 'bx_podcasts_fav_media_track' AND `table_lists` = '' AND `pruning` = '31536000' AND `is_on` = '1' AND `is_undo` = '1' AND `is_public` = '1' AND `base_url` = 'page.php?i=view-podcast-media&id={object_id}' AND `trigger_table` = 'bx_podcasts_files2podcasts' AND `trigger_field_id` = 'id' AND `trigger_field_author` = 'author' AND `trigger_field_count` = 'favorites' AND `class_name` = '' AND `class_file` = '');
INSERT INTO `sys_objects_feature` (`name`, `module`, `is_on`, `is_undo`, `base_url`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_flag`, `class_name`, `class_file`) SELECT 'bx_podcasts', 'bx_podcasts', '1', '1', 'page.php?i=view-podcast&id={object_id}', 'bx_podcasts_podcasts', 'id', 'author', 'featured', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_feature` WHERE `name` = 'bx_podcasts' AND `module` = 'bx_podcasts' AND `is_on` = '1' AND `is_undo` = '1' AND `base_url` = 'page.php?i=view-podcast&id={object_id}' AND `trigger_table` = 'bx_podcasts_podcasts' AND `trigger_field_id` = 'id' AND `trigger_field_author` = 'author' AND `trigger_field_flag` = 'featured' AND `class_name` = '' AND `class_file` = '');
INSERT INTO `sys_objects_feature` (`name`, `module`, `is_on`, `is_undo`, `base_url`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_flag`, `class_name`, `class_file`) SELECT 'bx_podcasts_media', 'bx_podcasts', '1', '1', 'page.php?i=view-podcast-media&id={object_id}', 'bx_podcasts_files2podcasts', 'id', '', 'featured', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_feature` WHERE `name` = 'bx_podcasts_media' AND `module` = 'bx_podcasts' AND `is_on` = '1' AND `is_undo` = '1' AND `base_url` = 'page.php?i=view-podcast-media&id={object_id}' AND `trigger_table` = 'bx_podcasts_files2podcasts' AND `trigger_field_id` = 'id' AND `trigger_field_author` = '' AND `trigger_field_flag` = 'featured' AND `class_name` = '' AND `class_file` = '');
INSERT INTO `sys_objects_content_info` (`name`, `title`, `alert_unit`, `alert_action_add`, `alert_action_update`, `alert_action_delete`, `class_name`, `class_file`) SELECT 'bx_podcasts', '_bx_podcasts', 'bx_podcasts', 'added', 'edited', 'deleted', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_content_info` WHERE `alert_unit` = 'bx_podcasts' AND `alert_action_add` = 'added');
INSERT INTO `sys_objects_content_info` (`name`, `title`, `alert_unit`, `alert_action_add`, `alert_action_update`, `alert_action_delete`, `class_name`, `class_file`) SELECT 'bx_podcasts_media', '_bx_podcasts_media', 'bx_podcasts', 'media_added', '', 'media_deleted', 'BxPodcastsContentInfoMedia', 'modules/boonex/podcasts/classes/BxPodcastsContentInfoMedia.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_content_info` WHERE `alert_unit` = 'bx_podcasts' AND `alert_action_add` = 'media_added');
INSERT INTO `sys_objects_content_info` (`name`, `title`, `alert_unit`, `alert_action_add`, `alert_action_update`, `alert_action_delete`, `class_name`, `class_file`) SELECT 'bx_podcasts_cmts', '_bx_podcasts_cmts', 'bx_podcasts', 'commentPost', 'commentUpdated', 'commentRemoved', 'BxDolContentInfoCmts', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_content_info` WHERE `alert_unit` = 'bx_podcasts' AND `alert_action_add` = 'commentPost');
INSERT INTO `sys_objects_content_info` (`name`, `title`, `alert_unit`, `alert_action_add`, `alert_action_update`, `alert_action_delete`, `class_name`, `class_file`) SELECT 'bx_podcasts_media_cmts', '_bx_podcasts_media_cmts', 'bx_podcasts_media', 'commentPost', 'commentUpdated', 'commentRemoved', 'BxDolContentInfoCmts', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_content_info` WHERE `alert_unit` = 'bx_podcasts_media' AND `alert_action_add` = 'commentPost');
INSERT INTO `sys_content_info_grids` (`object`, `grid_object`, `grid_field_id`, `condition`, `selection`) SELECT 'bx_podcasts', 'bx_podcasts_administration', 'id', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_content_info_grids` WHERE `grid_object` = 'bx_podcasts_administration');
INSERT INTO `sys_content_info_grids` (`object`, `grid_object`, `grid_field_id`, `condition`, `selection`) SELECT 'bx_podcasts', 'bx_podcasts_common', 'id', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_content_info_grids` WHERE `grid_object` = 'bx_podcasts_common');
INSERT INTO `sys_objects_search_extended` (`object`, `object_content_info`, `module`, `title`, `filter`, `active`, `class_name`, `class_file`) SELECT 'bx_podcasts', 'bx_podcasts', 'bx_podcasts', '_bx_podcasts_search_extended', '0', '1', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search_extended` WHERE `object` = 'bx_podcasts');
INSERT INTO `sys_objects_search_extended` (`object`, `object_content_info`, `module`, `title`, `filter`, `active`, `class_name`, `class_file`) SELECT 'bx_podcasts_media', 'bx_podcasts_media', 'bx_podcasts', '_bx_podcasts_search_extended_media', '0', '1', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search_extended` WHERE `object` = 'bx_podcasts_media');
INSERT INTO `sys_objects_search_extended` (`object`, `object_content_info`, `module`, `title`, `filter`, `active`, `class_name`, `class_file`) SELECT 'bx_podcasts_cmts', 'bx_podcasts_cmts', 'bx_podcasts', '_bx_podcasts_search_extended_cmts', '0', '1', 'BxTemplSearchExtendedCmts', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search_extended` WHERE `object` = 'bx_podcasts_cmts');
INSERT INTO `sys_objects_search_extended` (`object`, `object_content_info`, `module`, `title`, `filter`, `active`, `class_name`, `class_file`) SELECT 'bx_podcasts_media_cmts', 'bx_podcasts_media_cmts', 'bx_podcasts', '_bx_podcasts_search_extended_media_cmts', '0', '1', 'BxTemplSearchExtendedCmts', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search_extended` WHERE `object` = 'bx_podcasts_media_cmts');
INSERT INTO `sys_std_pages` (`index`, `name`, `header`, `caption`, `icon`) SELECT '3', 'bx_podcasts', '_bx_podcasts', '_bx_podcasts', 'bx_podcasts@modules/boonex/podcasts/|std-icon.svg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_std_pages` WHERE `name` = 'bx_podcasts');
INSERT INTO `sys_std_widgets` (`page_id`, `module`, `type`, `url`, `click`, `icon`, `caption`, `cnt_notices`, `cnt_actions`, `featured`) SELECT (SELECT `id` FROM (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'bx_podcasts' ORDER BY `id` LIMIT 1) AS `ref`), 'bx_podcasts', 'content', '{url_studio}module.php?name=bx_podcasts', '', 'bx_podcasts@modules/boonex/podcasts/|std-icon.svg', '_bx_podcasts', '', 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_actions\";s:6:\"params\";a:0:{}s:5:\"class\";s:18:\"TemplStudioModules\";}', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_std_widgets` WHERE `module` = 'bx_podcasts' AND `type` = 'content' AND `caption` = '_bx_podcasts');
INSERT INTO `sys_std_pages_widgets` (`page_id`, `widget_id`, `order`) SELECT (SELECT `id` FROM (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'home' ORDER BY `id` LIMIT 1) AS `ref`), (SELECT `id` FROM (SELECT `id` FROM `sys_std_widgets` WHERE `module` = 'bx_podcasts' AND `type` = 'content' AND `caption` = '_bx_podcasts' ORDER BY `id` LIMIT 1) AS `ref`), '86' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_std_pages_widgets` WHERE `page_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'home' ORDER BY `id` LIMIT 1) AS `ref`) AND `widget_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_std_widgets` WHERE `module` = 'bx_podcasts' AND `type` = 'content' AND `caption` = '_bx_podcasts' ORDER BY `id` LIMIT 1) AS `ref`));
SQL);


