-- TABLE: entries
CREATE TABLE IF NOT EXISTS `bx_podcasts_podcasts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `author` int(10) unsigned NOT NULL,
  `added` int(11) NOT NULL,
  `changed` int(11) NOT NULL,
  `thumb` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `text` text NOT NULL,
  `labels` text NOT NULL,
  `location` text NOT NULL,
  `subtitle` varchar(255) NOT NULL default '',
  `category` varchar(64) NOT NULL default '',
  `type` varchar(32) NOT NULL DEFAULT 1,
  `owner_name` varchar(255) NOT NULL default '',
  `owner_email` varchar(255) NOT NULL default '',
  `copyright` varchar(255) NOT NULL default '',
  `link` varchar(255) NOT NULL default '',
  `source` varchar(16) NOT NULL default 'manual',
  `external_url` varchar(255) NOT NULL default '',
  `episodes_limit` int(10) unsigned NOT NULL default '10',
  `views` int(11) NOT NULL default '0',
  `rate` float NOT NULL default '0',
  `votes` int(11) NOT NULL default '0',
  `rrate` float NOT NULL default '0',
  `rvotes` int(11) NOT NULL default '0',
  `score` int(11) NOT NULL default '0',
  `sc_up` int(11) NOT NULL default '0',
  `sc_down` int(11) NOT NULL default '0',
  `favorites` int(11) NOT NULL default '0',
  `comments` int(11) NOT NULL default '0',
  `reports` int(11) NOT NULL default '0',
  `featured` int(11) NOT NULL default '0',
  `cf` int(11) NOT NULL default '1',
  `allow_view_to` varchar(16) NOT NULL DEFAULT '3',
  `status` enum('active','awaiting','failed','hidden') NOT NULL DEFAULT 'active',
  `status_admin` enum('active','hidden','pending') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  FULLTEXT KEY `title_text` (`title`,`text`)
);

-- TABLE: storages & transcoders
CREATE TABLE IF NOT EXISTS `bx_podcasts_files` (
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
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_photos_resized` (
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
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_sounds_resized` (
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
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_files2podcasts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `content_id` int(10) unsigned NOT NULL,
  `file_id` int(11) NOT NULL,
  `external_id` varchar(255) DEFAULT NULL,
  `author` int(10) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `text` text NOT NULL,
  `views` int(11) NOT NULL,
  `rate` float NOT NULL,
  `votes` int(11) NOT NULL,
  `score` int(11) NOT NULL default '0',
  `sc_up` int(11) NOT NULL default '0',
  `sc_down` int(11) NOT NULL default '0',
  `favorites` int(11) NOT NULL default '0',
  `comments` int(11) NOT NULL,
  `reports` int(11) NOT NULL default '0',
  `featured` int(11) NOT NULL default '0',
  `cf` int(11) NOT NULL default '1',
  `data` text NOT NULL,
  `exif` text NOT NULL,
  `order` int(11) NOT NULL,
  `season` int(11) NOT NULL default '0',
  `episode` int(11) NOT NULL default '0',
  `published` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `file_content` (`file_id`,`content_id`),
  UNIQUE KEY `content_external` (`content_id`,`external_id`(191)),
  KEY `content_id` (`content_id`),
  KEY `published` (`content_id`,`published`),
  FULLTEXT KEY `search_fields` (`title`)
);

-- TABLE: comments
CREATE TABLE IF NOT EXISTS `bx_podcasts_cmts` (
  `cmt_id` int(11) NOT NULL AUTO_INCREMENT,
  `cmt_parent_id` int(11) NOT NULL DEFAULT '0',
  `cmt_vparent_id` int(11) NOT NULL DEFAULT '0',
  `cmt_object_id` int(11) NOT NULL DEFAULT '0',
  `cmt_author_id` int(11) NOT NULL DEFAULT '0',
  `cmt_level` int(11) NOT NULL DEFAULT '0',
  `cmt_text` text NOT NULL,
  `cmt_mood` tinyint(4) NOT NULL DEFAULT '0',
  `cmt_rate` int(11) NOT NULL DEFAULT '0',
  `cmt_rate_count` int(11) NOT NULL DEFAULT '0',
  `cmt_time` int(11) unsigned NOT NULL DEFAULT '0',
  `cmt_replies` int(11) NOT NULL DEFAULT '0',
  `cmt_pinned` int(11) NOT NULL default '0',
  `cmt_cf` int(11) NOT NULL default '1',
  PRIMARY KEY (`cmt_id`),
  KEY `cmt_object_id` (`cmt_object_id`,`cmt_parent_id`),
  FULLTEXT KEY `search_fields` (`cmt_text`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_cmts_notes` (
  `cmt_id` int(11) NOT NULL AUTO_INCREMENT,
  `cmt_parent_id` int(11) NOT NULL DEFAULT '0',
  `cmt_vparent_id` int(11) NOT NULL DEFAULT '0',
  `cmt_object_id` int(11) NOT NULL DEFAULT '0',
  `cmt_author_id` int(11) NOT NULL DEFAULT '0',
  `cmt_level` int(11) NOT NULL DEFAULT '0',
  `cmt_text` text NOT NULL,
  `cmt_mood` tinyint(4) NOT NULL DEFAULT '0',
  `cmt_rate` int(11) NOT NULL DEFAULT '0',
  `cmt_rate_count` int(11) NOT NULL DEFAULT '0',
  `cmt_time` int(11) unsigned NOT NULL DEFAULT '0',
  `cmt_replies` int(11) NOT NULL DEFAULT '0',
  `cmt_pinned` int(11) NOT NULL default '0',
  PRIMARY KEY (`cmt_id`),
  KEY `cmt_object_id` (`cmt_object_id`,`cmt_parent_id`),
  FULLTEXT KEY `search_fields` (`cmt_text`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_cmts_media` (
  `cmt_id` int(11) NOT NULL AUTO_INCREMENT,
  `cmt_parent_id` int(11) NOT NULL DEFAULT '0',
  `cmt_vparent_id` int(11) NOT NULL DEFAULT '0',
  `cmt_object_id` int(11) NOT NULL DEFAULT '0',
  `cmt_author_id` int(11) NOT NULL DEFAULT '0',
  `cmt_level` int(11) NOT NULL DEFAULT '0',
  `cmt_text` text NOT NULL,
  `cmt_mood` tinyint(4) NOT NULL DEFAULT '0',
  `cmt_rate` int(11) NOT NULL DEFAULT '0',
  `cmt_rate_count` int(11) NOT NULL DEFAULT '0',
  `cmt_time` int(11) unsigned NOT NULL DEFAULT '0',
  `cmt_replies` int(11) NOT NULL DEFAULT '0',
  `cmt_pinned` int(11) NOT NULL default '0',
  `cmt_cf` int(11) NOT NULL default '1',
  PRIMARY KEY (`cmt_id`),
  KEY `cmt_object_id` (`cmt_object_id`,`cmt_parent_id`),
  FULLTEXT KEY `search_fields` (`cmt_text`)
);

-- TABLE: votes
CREATE TABLE IF NOT EXISTS `bx_podcasts_votes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `count` int(11) NOT NULL default '0',
  `sum` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_votes_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `author_nip` int(11) unsigned NOT NULL default '0',
  `value` tinyint(4) NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`, `author_nip`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_votes_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `count` int(11) NOT NULL default '0',
  `sum` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_votes_media_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `author_nip` int(11) unsigned NOT NULL default '0',
  `value` tinyint(4) NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`, `author_nip`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_reactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `reaction` varchar(32) NOT NULL default '',
  `count` int(11) NOT NULL default '0',
  `sum` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `reaction` (`object_id`, `reaction`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_reactions_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `author_nip` int(11) unsigned NOT NULL default '0',
  `reaction` varchar(32) NOT NULL default '',
  `value` tinyint(4) NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`, `author_nip`)
);

-- TABLE: views
CREATE TABLE `bx_podcasts_views_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `viewer_id` int(11) NOT NULL default '0',
  `viewer_nip` int(11) unsigned NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `id` (`object_id`,`viewer_id`,`viewer_nip`)
);

CREATE TABLE `bx_podcasts_views_media_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `viewer_id` int(11) NOT NULL default '0',
  `viewer_nip` int(11) unsigned NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `id` (`object_id`,`viewer_id`,`viewer_nip`)
);

-- TABLE: metas
CREATE TABLE `bx_podcasts_meta_keywords` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(10) unsigned NOT NULL,
  `keyword` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `object_id` (`object_id`),
  KEY `keyword` (`keyword`)
);

CREATE TABLE `bx_podcasts_meta_keywords_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(10) unsigned NOT NULL,
  `keyword` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `object_id` (`object_id`),
  KEY `keyword` (`keyword`)
);

CREATE TABLE `bx_podcasts_meta_keywords_media_camera` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(10) unsigned NOT NULL,
  `keyword` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `object_id` (`object_id`),
  KEY `keyword` (`keyword`)
);

CREATE TABLE `bx_podcasts_meta_locations` (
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
);

CREATE TABLE `bx_podcasts_meta_mentions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(10) unsigned NOT NULL,
  `profile_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `object_id` (`object_id`),
  KEY `profile_id` (`profile_id`)
);

-- TABLE: reports
CREATE TABLE IF NOT EXISTS `bx_podcasts_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `count` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_reports_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `author_nip` int(11) unsigned NOT NULL default '0',
  `type` varchar(32) NOT NULL default '',
  `text` text NOT NULL default '',
  `date` int(11) NOT NULL default '0',
  `checked_by` int(11) NOT NULL default '0',
  `status` tinyint(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `report` (`object_id`, `author_nip`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_reports_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `count` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_reports_media_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `author_nip` int(11) unsigned NOT NULL default '0',
  `type` varchar(32) NOT NULL default '',
  `text` text NOT NULL default '',
  `date` int(11) NOT NULL default '0',
  `checked_by` int(11) NOT NULL default '0',
  `status` tinyint(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `report` (`object_id`, `author_nip`)
);

-- TABLE: favorites
CREATE TABLE `bx_podcasts_favorites_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `list_id` int(11) NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  KEY `author_saved` (`author_id`,`id`),
  PRIMARY KEY (`id`),
  KEY `id` (`object_id`,`author_id`)
);

CREATE TABLE `bx_podcasts_fav_media_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `id` (`object_id`,`author_id`)
);

CREATE TABLE `bx_podcasts_favorites_lists` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `author_id` int(11) NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  `allow_view_favorite_list_to` varchar(16) NOT NULL DEFAULT '3',
   PRIMARY KEY (`id`)
);

-- TABLE: scores
CREATE TABLE IF NOT EXISTS `bx_podcasts_scores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `count_up` int(11) NOT NULL default '0',
  `count_down` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_scores_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `author_nip` int(11) unsigned NOT NULL default '0',
  `type` varchar(8) NOT NULL default '',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`, `author_nip`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_scores_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `count_up` int(11) NOT NULL default '0',
  `count_down` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
);

CREATE TABLE IF NOT EXISTS `bx_podcasts_scores_media_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `author_nip` int(11) unsigned NOT NULL default '0',
  `type` varchar(8) NOT NULL default '',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`, `author_nip`)
);


-- STORAGES & TRANSCODERS
SET @sStorageEngine = (SELECT `value` FROM `sys_options` WHERE `name` = 'sys_storage_default');

INSERT INTO `sys_objects_storage` (`object`, `engine`, `params`, `token_life`, `cache_control`, `levels`, `table_files`, `ext_mode`, `ext_allow`, `ext_deny`, `quota_size`, `current_size`, `quota_number`, `current_number`, `max_file_size`, `ts`) VALUES
('bx_podcasts_files', @sStorageEngine, '', 360, 2592000, 3, 'bx_podcasts_files', 'allow-deny', '{video},{audio},{image}', '', 0, 0, 0, 0, 0, 0),
('bx_podcasts_photos_resized', @sStorageEngine, '', 360, 2592000, 3, 'bx_podcasts_photos_resized', 'allow-deny', '{image},{video},{audio}', '', 0, 0, 0, 0, 0, 0),
('bx_podcasts_sounds_resized', @sStorageEngine, '', 360, 2592000, 3, 'bx_podcasts_sounds_resized', 'allow-deny', '{audio}', '', 0, 0, 0, 0, 0, 0);

INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) VALUES
('bx_podcasts_preview', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:"object";s:17:"bx_podcasts_files";}', 'no', '1', '2592000', '0', '', ''),
('bx_podcasts_browse', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:"object";s:17:"bx_podcasts_files";}', 'no', '1', '2592000', '0', '', ''),
('bx_podcasts_big', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:"object";s:17:"bx_podcasts_files";}', 'no', '1', '2592000', '0', '', ''),
('bx_podcasts_video_poster_browse', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:"object";s:17:"bx_podcasts_files";}', 'no', 0, 0, 0, 'BxDolTranscoderVideo', ''),
('bx_podcasts_video_poster_preview', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:"object";s:17:"bx_podcasts_files";}', 'no', 0, 0, 0, 'BxDolTranscoderVideo', ''),
('bx_podcasts_video_poster_big', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:"object";s:17:"bx_podcasts_files";}', 'no', 0, 0, 0, 'BxDolTranscoderVideo', ''),
('bx_podcasts_video_mp4', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:"object";s:17:"bx_podcasts_files";}', 'no', 0, 0, 0, 'BxDolTranscoderVideo', ''),
('bx_podcasts_video_mp4_hd', 'bx_podcasts_photos_resized', 'Storage', 'a:1:{s:6:"object";s:17:"bx_podcasts_files";}', 'no', 0, 0, 0, 'BxDolTranscoderVideo', ''),
('bx_podcasts_sounds_mp3', 'bx_podcasts_sounds_resized', 'Storage', 'a:1:{s:6:"object";s:17:"bx_podcasts_files";}', 'no', '0', '0', '0', 'BxDolTranscoderAudio', ''),
('bx_podcasts_proxy_preview', 'bx_podcasts_photos_resized', 'Proxy', 'a:4:{s:6:"object";s:17:"bx_podcasts_files";s:5:"image";s:19:"bx_podcasts_preview";s:12:"video_poster";s:32:"bx_podcasts_video_poster_preview";s:5:"video";a:4:{i:0;s:21:"bx_podcasts_video_mp4";i:1;s:24:"bx_podcasts_video_mp4_hd";i:2;s:31:"bx_podcasts_video_poster_browse";i:3;s:28:"bx_podcasts_video_poster_big";}}', 'no', 0, 0, 0, 'BxDolTranscoderProxy', ''),
('bx_podcasts_proxy_browse', 'bx_podcasts_photos_resized', 'Proxy', 'a:4:{s:6:"object";s:17:"bx_podcasts_files";s:5:"image";s:18:"bx_podcasts_browse";s:12:"video_poster";s:31:"bx_podcasts_video_poster_browse";s:5:"video";a:2:{i:0;s:21:"bx_podcasts_video_mp4";i:1;s:24:"bx_podcasts_video_mp4_hd";}}', 'no', 0, 0, 0, 'BxDolTranscoderProxy', ''),
('bx_podcasts_proxy_cover', 'bx_podcasts_photos_resized', 'Proxy', 'a:4:{s:6:"object";s:17:"bx_podcasts_files";s:5:"image";s:15:"bx_podcasts_big";s:12:"video_poster";s:28:"bx_podcasts_video_poster_big";s:5:"video";a:2:{i:0;s:21:"bx_podcasts_video_mp4";i:1;s:24:"bx_podcasts_video_mp4_hd";}}', 'no', 0, 0, 0, 'BxDolTranscoderProxy', '');

INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) VALUES 
('bx_podcasts_preview', 'Resize', 'a:3:{s:1:"w";s:3:"300";s:1:"h";s:3:"300";s:13:"square_resize";s:1:"1";}', '0'),
('bx_podcasts_browse', 'Resize', 'a:1:{s:1:"h";s:3:"180";}', '0'),
('bx_podcasts_big', 'Resize', 'a:2:{s:1:"w";s:4:"1280";s:1:"h";s:4:"1280";}', '0'),
('bx_podcasts_video_poster_browse', 'Poster', 'a:2:{s:1:"h";s:3:"180";s:10:"force_type";s:3:"jpg";}', 0),
('bx_podcasts_video_poster_preview', 'Poster', 'a:2:{s:1:"h";s:3:"480";s:10:"force_type";s:3:"jpg";}', 0),
('bx_podcasts_video_poster_preview', 'Resize', 'a:3:{s:1:"w";s:3:"300";s:1:"h";s:3:"300";s:13:"square_resize";s:1:"1";}', 10),
('bx_podcasts_video_poster_big', 'Poster', 'a:2:{s:1:"h";s:3:"480";s:10:"force_type";s:3:"jpg";}', 0),
('bx_podcasts_video_mp4', 'Mp4', 'a:2:{s:1:"h";s:3:"480";s:10:"force_type";s:3:"mp4";}', 0),
('bx_podcasts_video_mp4_hd', 'Mp4', 'a:3:{s:1:"h";s:3:"720";s:13:"video_bitrate";s:4:"1536";s:10:"force_type";s:3:"mp4";}', 0),
('bx_podcasts_sounds_mp3', 'Mp3', 'a:0:{}', 0);


-- FORMS
INSERT INTO `sys_objects_form`(`object`, `module`, `title`, `action`, `form_attrs`, `table`, `key`, `uri`, `uri_title`, `submit_name`, `params`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts', 'bx_podcasts', '_bx_podcasts_form_entry', '', 'a:1:{s:7:\"enctype\";s:19:\"multipart/form-data\";}', 'bx_podcasts_podcasts', 'id', '', '', 'do_submit', '', 0, 1, 'BxPodcastsFormEntry', 'modules/boonex/podcasts/classes/BxPodcastsFormEntry.php');

INSERT INTO `sys_form_displays`(`object`, `display_name`, `module`, `view_mode`, `title`) VALUES 
('bx_podcasts', 'bx_podcasts_entry_add', 'bx_podcasts', 0, '_bx_podcasts_form_entry_display_add'),
('bx_podcasts', 'bx_podcasts_entry_edit', 'bx_podcasts', 0, '_bx_podcasts_form_entry_display_edit'),
('bx_podcasts', 'bx_podcasts_entry_add_images', 'bx_podcasts', 0, '_bx_podcasts_form_entry_display_add_images'),
('bx_podcasts', 'bx_podcasts_entry_delete', 'bx_podcasts', 0, '_bx_podcasts_form_entry_display_delete'),
('bx_podcasts', 'bx_podcasts_entry_view', 'bx_podcasts', 1, '_bx_podcasts_form_entry_display_view');

INSERT INTO `sys_form_inputs`(`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) VALUES 
('bx_podcasts', 'bx_podcasts', 'delete_confirm', 1, '', 0, 'checkbox', '_bx_podcasts_form_entry_input_sys_delete_confirm', '_bx_podcasts_form_entry_input_delete_confirm', '_bx_podcasts_form_entry_input_delete_confirm_info', 1, 0, 0, '', '', '', 'Avail', '', '_bx_podcasts_form_entry_input_delete_confirm_error', '', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'do_submit', '_bx_podcasts_form_entry_input_do_submit', '', 0, 'submit', '_bx_podcasts_form_entry_input_sys_do_submit', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'do_cancel', '_sys_form_input_cancel', '', 0, 'button', '_sys_form_input_sys_cancel', '', '', 0, 0, 0, 'a:2:{s:7:"onclick";s:41:"window.open(''{edit_cancel_url}'', ''_self'')";s:5:"class";s:22:"bx-def-margin-sec-left";}', '', '', '', '', '', '', '', 0, 0),
('bx_podcasts', 'bx_podcasts', 'controls', '', 'do_submit,do_cancel', 0, 'input_set', '_sys_form_input_sys_controls', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0),
('bx_podcasts', 'bx_podcasts', 'title', '', '', 0, 'text', '_bx_podcasts_form_entry_input_sys_title', '_bx_podcasts_form_entry_input_title', '', 1, 0, 0, '', '', '', 'Length', 'a:2:{s:3:"min";i:3;s:3:"max";i:160;}', '_bx_podcasts_form_entry_input_title_err', 'Xss', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'text', '', '', 0, 'textarea', '_bx_podcasts_form_entry_input_sys_text', '_bx_podcasts_form_entry_input_text', '', 0, 0, 2, '', '', '', '', '', '', 'XssHtml', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'pictures', 'a:2:{i:0;s:17:"bx_podcasts_html5";i:1;s:24:"bx_podcasts_record_video";}', 'a:2:{s:17:"bx_podcasts_html5";s:25:"_sys_uploader_html5_title";s:24:"bx_podcasts_record_video";s:32:"_sys_uploader_record_video_title";}', 0, 'files', '_bx_podcasts_form_entry_input_sys_pictures', '_bx_podcasts_form_entry_input_pictures', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'cf', '1', '#!sys_content_filter', 0, 'select', '_sys_form_entry_input_sys_cf', '_sys_form_entry_input_cf', '', 0, 0, 0, '', '', '', '', '', '', 'Int', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'allow_view_to', '', '', 0, 'custom', '_bx_podcasts_form_entry_input_sys_allow_view_to', '_bx_podcasts_form_entry_input_allow_view_to', '', 1, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'location', '', '', 0, 'location', '_sys_form_input_sys_location', '_sys_form_input_location', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'added', '', '', 0, 'datetime', '_bx_podcasts_form_entry_input_sys_date_added', '_bx_podcasts_form_entry_input_date_added', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'changed', '', '', 0, 'datetime', '_bx_podcasts_form_entry_input_sys_date_changed', '_bx_podcasts_form_entry_input_date_changed', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'labels', '', '', 0, 'custom', '_sys_form_input_sys_labels', '_sys_form_input_labels', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'subtitle', '', '', 0, 'text', '_bx_podcasts_form_entry_input_sys_subtitle', '_bx_podcasts_form_entry_input_subtitle', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'category', '', '#!bx_podcasts_cats', 0, 'select', '_bx_podcasts_form_entry_input_sys_category', '_bx_podcasts_form_entry_input_category', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'type', 1, '#!bx_podcasts_types', 0, 'select', '_bx_podcasts_form_entry_input_sys_type', '_bx_podcasts_form_entry_input_type', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'owner', '', '', 0, 'block_header', '_bx_podcasts_form_entry_input_sys_owner', '_bx_podcasts_form_entry_input_owner', '', 0, 1, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'owner_end', '', '', 0, 'block_end', '', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0),
('bx_podcasts', 'bx_podcasts', 'privacy', '', '', 0, 'block_header', '_bx_podcasts_form_entry_input_sys_privacy', '_bx_podcasts_form_entry_input_privacy', '', 0, 1, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'privacy_end', '', '', 0, 'block_end', '', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0),
('bx_podcasts', 'bx_podcasts', 'owner_name', '', '', 0, 'text', '_bx_podcasts_form_entry_input_sys_owner_name', '_bx_podcasts_form_entry_input_owner_name', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'owner_email', '', '', 0, 'text', '_bx_podcasts_form_entry_input_sys_owner_email', '_bx_podcasts_form_entry_input_owner_email', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'copyright', '', '', 0, 'text', '_bx_podcasts_form_entry_input_sys_copyright', '_bx_podcasts_form_entry_input_copyright', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'link', '', '', 0, 'text', '_bx_podcasts_form_entry_input_sys_link', '_bx_podcasts_form_entry_input_link', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'source', 'manual', '', 0, 'select', '_bx_podcasts_form_entry_input_sys_source', '_bx_podcasts_form_entry_input_source', '_bx_podcasts_form_entry_input_source_info', 1, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'external_url', '', '', 0, 'text', '_bx_podcasts_form_entry_input_sys_external_url', '_bx_podcasts_form_entry_input_external_url', '_bx_podcasts_form_entry_input_external_url_info', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts', 'bx_podcasts', 'episodes_limit', '10', '', 0, 'text', '_bx_podcasts_form_entry_input_sys_episodes_limit', '_bx_podcasts_form_entry_input_episodes_limit', '_bx_podcasts_form_entry_input_episodes_limit_info', 0, 0, 0, '', '', '', '', '', '', 'Int', '', 1, 0);

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) VALUES
('bx_podcasts_entry_add', 'delete_confirm', 2147483647, 0, 1),
('bx_podcasts_entry_add', 'title', 2147483647, 1, 2),
('bx_podcasts_entry_add', 'subtitle', 2147483647, 1, 3),
('bx_podcasts_entry_add', 'type', 2147483647, 1, 4),
('bx_podcasts_entry_add', 'category', 2147483647, 1, 5),
('bx_podcasts_entry_add', 'text', 2147483647, 1, 6),
('bx_podcasts_entry_add', 'source', 2147483647, 1, 7),
('bx_podcasts_entry_add', 'pictures', 2147483647, 1, 8),
('bx_podcasts_entry_add', 'external_url', 2147483647, 1, 9),
('bx_podcasts_entry_add', 'episodes_limit', 2147483647, 1, 10),
('bx_podcasts_entry_add', 'owner', 2147483647, 1, 11),
('bx_podcasts_entry_add', 'owner_name', 2147483647, 1, 12),
('bx_podcasts_entry_add', 'owner_email', 2147483647, 1, 13),
('bx_podcasts_entry_add', 'copyright', 2147483647, 1, 14),
('bx_podcasts_entry_add', 'link', 2147483647, 1, 15),
('bx_podcasts_entry_add', 'owner_end', 2147483647, 1, 16),
('bx_podcasts_entry_add', 'privacy', 2147483647, 1, 17),
('bx_podcasts_entry_add', 'allow_view_to', 2147483647, 1, 18),
('bx_podcasts_entry_add', 'cf', 2147483647, 1, 19),
('bx_podcasts_entry_add', 'privacy_end', 2147483647, 1, 20),
('bx_podcasts_entry_add', 'location', 2147483647, 1, 21),
('bx_podcasts_entry_add', 'do_submit', 2147483647, 1, 22),

('bx_podcasts_entry_edit', 'delete_confirm', 2147483647, 0, 1),
('bx_podcasts_entry_edit', 'title', 2147483647, 1, 2),
('bx_podcasts_entry_edit', 'subtitle', 2147483647, 1, 3),
('bx_podcasts_entry_edit', 'type', 2147483647, 1, 4),
('bx_podcasts_entry_edit', 'category', 2147483647, 1, 5),
('bx_podcasts_entry_edit', 'text', 2147483647, 1, 6),
('bx_podcasts_entry_edit', 'source', 2147483647, 1, 7),
('bx_podcasts_entry_edit', 'pictures', 2147483647, 1, 8),
('bx_podcasts_entry_edit', 'external_url', 2147483647, 1, 9),
('bx_podcasts_entry_edit', 'episodes_limit', 2147483647, 1, 10),
('bx_podcasts_entry_edit', 'owner', 2147483647, 1, 11),
('bx_podcasts_entry_edit', 'owner_name', 2147483647, 1, 12),
('bx_podcasts_entry_edit', 'owner_email', 2147483647, 1, 13),
('bx_podcasts_entry_edit', 'copyright', 2147483647, 1, 14),
('bx_podcasts_entry_edit', 'link', 2147483647, 1, 15),
('bx_podcasts_entry_edit', 'owner_end', 2147483647, 1, 16),
('bx_podcasts_entry_edit', 'privacy', 2147483647, 1, 17),
('bx_podcasts_entry_edit', 'allow_view_to', 2147483647, 1, 18),
('bx_podcasts_entry_edit', 'cf', 2147483647, 1, 19),
('bx_podcasts_entry_edit', 'privacy_end', 2147483647, 1, 20),
('bx_podcasts_entry_edit', 'location', 2147483647, 1, 21),
('bx_podcasts_entry_edit', 'controls', 2147483647, 1, 22),
('bx_podcasts_entry_edit', 'do_submit', 2147483647, 1, 23),
('bx_podcasts_entry_edit', 'do_cancel', 2147483647, 1, 24),

('bx_podcasts_entry_add_images', 'delete_confirm', 2147483647, 0, 1),
('bx_podcasts_entry_add_images', 'title', 2147483647, 0, 2),
('bx_podcasts_entry_add_images', 'text', 2147483647, 0, 3),
('bx_podcasts_entry_add_images', 'allow_view_to', 2147483647, 0, 4),
('bx_podcasts_entry_add_images', 'location', 2147483647, 0, 5),
('bx_podcasts_entry_add_images', 'pictures', 2147483647, 1, 6),
('bx_podcasts_entry_add_images', 'do_submit', 2147483647, 1, 7),

('bx_podcasts_entry_view', 'delete_confirm', 2147483647, 0, 0),
('bx_podcasts_entry_view', 'allow_view_to', 2147483647, 0, 0),
('bx_podcasts_entry_view', 'do_submit', 2147483647, 0, 0),
('bx_podcasts_entry_view', 'text', 2147483647, 0, 0),
('bx_podcasts_entry_view', 'title', 2147483647, 0, 0),
('bx_podcasts_entry_view', 'pictures', 2147483647, 0, 0),
('bx_podcasts_entry_view', 'subtitle', 2147483647, 1, 1),
('bx_podcasts_entry_view', 'type', 2147483647, 1, 2),
('bx_podcasts_entry_view', 'category', 2147483647, 1, 3),
('bx_podcasts_entry_view', 'owner_name', 2147483647, 1, 4),
('bx_podcasts_entry_view', 'owner_email', 2147483647, 1, 5),
('bx_podcasts_entry_view', 'copyright', 2147483647, 1, 6),
('bx_podcasts_entry_view', 'link', 2147483647, 1, 7),
('bx_podcasts_entry_view', 'added', 2147483647, 1, 8),
('bx_podcasts_entry_view', 'changed', 2147483647, 1, 9),

('bx_podcasts_entry_delete', 'delete_confirm', 2147483647, 1, 1),
('bx_podcasts_entry_delete', 'do_submit', 2147483647, 1, 2),
('bx_podcasts_entry_delete', 'allow_view_to', 2147483647, 0, 0),
('bx_podcasts_entry_delete', 'pictures', 2147483647, 0, 0),
('bx_podcasts_entry_delete', 'text', 2147483647, 0, 0),
('bx_podcasts_entry_delete', 'title', 2147483647, 0, 0);

INSERT INTO `sys_objects_form`(`object`, `module`, `title`, `action`, `form_attrs`, `table`, `key`, `uri`, `uri_title`, `submit_name`, `params`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES 
('bx_podcasts_media', 'bx_podcasts', '_bx_podcasts_form_media', '', 'a:1:{s:7:\"enctype\";s:19:\"multipart/form-data\";}', 'bx_podcasts_files2podcasts', 'id', '', '', 'do_submit', '', 0, 1, 'BxPodcastsFormMedia', 'modules/boonex/podcasts/classes/BxPodcastsFormMedia.php');

INSERT INTO `sys_form_displays`(`object`, `display_name`, `module`, `view_mode`, `title`) VALUES 
('bx_podcasts_media', 'bx_podcasts_media_edit', 'bx_podcasts', 0, '_bx_podcasts_form_media_display_edit'),
('bx_podcasts_media', 'bx_podcasts_media_move', 'bx_podcasts', 0, '_bx_podcasts_form_media_display_move'),
('bx_podcasts_media', 'bx_podcasts_media_delete', 'bx_podcasts', 0, '_bx_podcasts_form_media_display_delete');

INSERT INTO `sys_form_inputs`(`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) VALUES 
('bx_podcasts_media', 'bx_podcasts', 'delete_confirm', 1, '', 0, 'checkbox', '_bx_podcasts_form_media_input_sys_delete_confirm', '_bx_podcasts_form_media_input_delete_confirm', '_bx_podcasts_form_media_input_delete_confirm_info', 1, 0, 0, '', '', '', 'Avail', '', '_bx_podcasts_form_media_input_delete_confirm_error', '', '', 1, 0),
('bx_podcasts_media', 'bx_podcasts', 'title', '', '', 0, 'text', '_bx_podcasts_form_media_input_sys_title', '_bx_podcasts_form_media_input_title', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts_media', 'bx_podcasts', 'text', '', '', 0, 'textarea', '_bx_podcasts_form_media_input_sys_text', '_bx_podcasts_form_media_input_text', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_podcasts_media', 'bx_podcasts', 'content_id', '', '', 0, 'select', '_bx_podcasts_form_media_input_sys_content_id', '_bx_podcasts_form_media_input_content_id', '', 0, 0, 0, '', '', '', '', '', '', 'Int', '', 1, 0),
('bx_podcasts_media', 'bx_podcasts', 'controls', '', 'do_submit,do_cancel', 0, 'input_set', '', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0),
('bx_podcasts_media', 'bx_podcasts', 'do_submit', '_bx_podcasts_form_media_input_do_submit', '', 0, 'submit', '_bx_podcasts_form_media_input_sys_do_submit', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_podcasts_media', 'bx_podcasts', 'do_cancel', '_bx_podcasts_form_media_input_do_cancel', '', 0, 'button', '_bx_podcasts_form_media_input_sys_do_cancel', '', '', 0, 0, 0, 'a:2:{s:7:"onclick";s:45:"$(''.bx-popup-applied:visible'').dolPopupHide()";s:5:"class";s:22:"bx-def-margin-sec-left";}', '', '', '', '', '', '', '', 0, 0),
('bx_podcasts_media', 'bx_podcasts', 'season', 0, '', 0, 'text', '_bx_podcasts_form_media_input_sys_season', '_bx_podcasts_form_media_input_season', '', 0, 0, 0, '', '', '', '', '', '', 'Int', '', 1, 0),
('bx_podcasts_media', 'bx_podcasts', 'episode', 0, '', 0, 'text', '_bx_podcasts_form_media_input_sys_episode', '_bx_podcasts_form_media_input_episode', '', 0, 0, 0, '', '', '', '', '', '', 'Int', '', 1, 0),
('bx_podcasts_media', 'bx_podcasts', 'published', '', '', 0, 'datetime', '_bx_podcasts_form_media_input_sys_published', '_bx_podcasts_form_media_input_published', '', 0, 0, 0, '', '', '', '', '', '', 'Int', '', 1, 0);

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) VALUES
('bx_podcasts_media_edit', 'title', 2147483647, 1, 1),
('bx_podcasts_media_edit', 'text', 2147483647, 1, 2),
('bx_podcasts_media_edit', 'season', 2147483647, 1, 3),
('bx_podcasts_media_edit', 'episode', 2147483647, 1, 4),
('bx_podcasts_media_edit', 'published', 2147483647, 1, 5),
('bx_podcasts_media_edit', 'controls', 2147483647, 1, 6),
('bx_podcasts_media_edit', 'do_submit', 2147483647, 1, 7),
('bx_podcasts_media_edit', 'do_cancel', 2147483647, 1, 8),

('bx_podcasts_media_move', 'content_id', 2147483647, 1, 1),
('bx_podcasts_media_move', 'controls', 2147483647, 1, 2),
('bx_podcasts_media_move', 'do_submit', 2147483647, 1, 3),
('bx_podcasts_media_move', 'do_cancel', 2147483647, 1, 4),

('bx_podcasts_media_delete', 'delete_confirm', 2147483647, 1, 1),
('bx_podcasts_media_delete', 'controls', 2147483647, 1, 2),
('bx_podcasts_media_delete', 'do_submit', 2147483647, 1, 3),
('bx_podcasts_media_delete', 'do_cancel', 2147483647, 1, 4);


-- PRE-VALUES
INSERT INTO `sys_form_pre_lists`(`key`, `title`, `module`, `use_for_sets`) VALUES
('bx_podcasts_cats', '_bx_podcasts_pre_lists_cats', 'bx_podcasts', '0'),
('bx_podcasts_types', '_bx_podcasts_pre_lists_types', 'bx_podcasts', '0');

INSERT INTO `sys_form_pre_values`(`Key`, `Value`, `Order`, `LKey`, `LKey2`) VALUES
('bx_podcasts_cats', '', 0, '_sys_please_select', ''),
('bx_podcasts_cats', '1', 1, '_bx_podcasts_cat_Arts', ''),
('bx_podcasts_cats', '2', 2, '_bx_podcasts_cat_Business', ''),
('bx_podcasts_cats', '3', 3, '_bx_podcasts_cat_Comedy', ''),
('bx_podcasts_cats', '4', 4, '_bx_podcasts_cat_Education', ''),
('bx_podcasts_cats', '5', 5, '_bx_podcasts_cat_Fiction', ''),
('bx_podcasts_cats', '6', 6, '_bx_podcasts_cat_Government', ''),
('bx_podcasts_cats', '7', 7, '_bx_podcasts_cat_History', ''),
('bx_podcasts_cats', '8', 8, '_bx_podcasts_cat_Health_Fitness', ''),
('bx_podcasts_cats', '9', 9, '_bx_podcasts_cat_Kids_Family', ''),
('bx_podcasts_cats', '10', 10, '_bx_podcasts_cat_Leisure', ''),
('bx_podcasts_cats', '11', 11, '_bx_podcasts_cat_Music', ''),
('bx_podcasts_cats', '12', 12, '_bx_podcasts_cat_News', ''),
('bx_podcasts_cats', '13', 13, '_bx_podcasts_cat_Religion_Spirituality', ''),
('bx_podcasts_cats', '14', 14, '_bx_podcasts_cat_Science', ''),
('bx_podcasts_cats', '15', 15, '_bx_podcasts_cat_Society_Culture', ''),
('bx_podcasts_cats', '16', 16, '_bx_podcasts_cat_Sports', ''),
('bx_podcasts_cats', '17', 17, '_bx_podcasts_cat_Technology', ''),
('bx_podcasts_cats', '18', 18, '_bx_podcasts_cat_True_Crime', ''),
('bx_podcasts_cats', '19', 19, '_bx_podcasts_cat_TV_Film', '');

INSERT INTO `sys_form_pre_values`(`Key`, `Value`, `Order`, `LKey`, `LKey2`) VALUES
('bx_podcasts_types', '1', 1, '_bx_podcasts_type_episodic', ''),
('bx_podcasts_types', '2', 2, '_bx_podcasts_type_serial', '');


-- COMMENTS
INSERT INTO `sys_objects_cmts` (`Name`, `Module`, `Table`, `CharsPostMin`, `CharsPostMax`, `CharsDisplayMax`, `Html`, `PerView`, `PerViewReplies`, `BrowseType`, `IsBrowseSwitch`, `PostFormPosition`, `NumberOfLevels`, `IsDisplaySwitch`, `IsRatable`, `ViewingThreshold`, `IsOn`, `RootStylePrefix`, `BaseUrl`, `ObjectVote`, `TriggerTable`, `TriggerFieldId`, `TriggerFieldAuthor`, `TriggerFieldTitle`, `TriggerFieldComments`, `ClassName`, `ClassFile`) VALUES
('bx_podcasts', 'bx_podcasts', 'bx_podcasts_cmts', 1, 5000, 1000, 3, 5, 3, 'tail', 1, 'bottom', 1, 1, 1, -3, 1, 'cmt', 'page.php?i=view-podcast&id={object_id}', '', 'bx_podcasts_podcasts', 'id', 'author', 'title', 'comments', '', ''),
('bx_podcasts_notes', 'bx_podcasts', 'bx_podcasts_cmts_notes', 1, 5000, 1000, 0, 5, 3, 'tail', 1, 'bottom', 1, 1, 1, -3, 1, 'cmt', 'page.php?i=view-post&id={object_id}', '', 'bx_podcasts_podcasts', 'id', 'author', 'title', '', 'BxTemplCmtsNotes', ''),
('bx_podcasts_media', 'bx_podcasts', 'bx_podcasts_cmts_media', 1, 5000, 1000, 3, 5, 3, 'tail', 1, 'bottom', 1, 1, 1, -3, 1, 'cmt', 'page.php?i=view-podcast-media&id={object_id}', '', 'bx_podcasts_files2podcasts', 'id', 'author', 'title', 'comments', 'BxPodcastsCmtsMedia', 'modules/boonex/podcasts/classes/BxPodcastsCmtsMedia.php');


-- VOTES
INSERT INTO `sys_objects_vote` (`Name`, `Module`, `TableMain`, `TableTrack`, `PostTimeout`, `MinValue`, `MaxValue`, `IsUndo`, `IsOn`, `TriggerTable`, `TriggerFieldId`, `TriggerFieldAuthor`, `TriggerFieldRate`, `TriggerFieldRateCount`, `ClassName`, `ClassFile`) VALUES 
('bx_podcasts', 'bx_podcasts', 'bx_podcasts_votes', 'bx_podcasts_votes_track', '604800', '1', '1', '0', '1', 'bx_podcasts_podcasts', 'id', 'author', 'rate', 'votes', '', ''),
('bx_podcasts_media', 'bx_podcasts', 'bx_podcasts_votes_media', 'bx_podcasts_votes_media_track', '604800', '1', '1', '0', '1', 'bx_podcasts_files2podcasts', 'id', 'author', 'rate', 'votes', 'BxPodcastsVoteLikesMedia', 'modules/boonex/podcasts/classes/BxPodcastsVoteLikesMedia.php'),

('bx_podcasts_reactions', 'bx_podcasts', 'bx_podcasts_reactions', 'bx_podcasts_reactions_track', '604800', '1', '1', '1', '1', 'bx_podcasts_podcasts', 'id', 'author', 'rrate', 'rvotes', 'BxTemplVoteReactions', '');


-- SCORES
INSERT INTO `sys_objects_score` (`name`, `module`, `table_main`, `table_track`, `post_timeout`, `is_on`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_score`, `trigger_field_cup`, `trigger_field_cdown`, `class_name`, `class_file`) VALUES 
('bx_podcasts', 'bx_podcasts', 'bx_podcasts_scores', 'bx_podcasts_scores_track', '604800', '0', 'bx_podcasts_podcasts', 'id', 'author', 'score', 'sc_up', 'sc_down', '', ''),
('bx_podcasts_media', 'bx_podcasts', 'bx_podcasts_scores_media', 'bx_podcasts_scores_media_track', '604800', '0', 'bx_podcasts_files2podcasts', 'id', 'author', 'score', 'sc_up', 'sc_down', '', '');


-- REPORTS
INSERT INTO `sys_objects_report` (`name`, `module`, `table_main`, `table_track`, `is_on`, `base_url`, `object_comment`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) VALUES 
('bx_podcasts', 'bx_podcasts', 'bx_podcasts_reports', 'bx_podcasts_reports_track', '1', 'page.php?i=view-podcast&id={object_id}', 'bx_podcasts_notes', 'bx_podcasts_podcasts', 'id', 'author', 'reports', '', ''),
('bx_podcasts_media', 'bx_podcasts', 'bx_podcasts_reports_media', 'bx_podcasts_reports_media_track', '1', 'page.php?i=view-podcast-media&id={object_id}', '', 'bx_podcasts_files2podcasts', 'id', 'author', 'reports', '', '');


-- VIEWS
INSERT INTO `sys_objects_view` (`name`, `module`, `table_track`, `period`, `is_on`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) VALUES 
('bx_podcasts', 'bx_podcasts', 'bx_podcasts_views_track', '86400', '1', 'bx_podcasts_podcasts', 'id', '', 'views', '', ''),
('bx_podcasts_media', 'bx_podcasts', 'bx_podcasts_views_media_track', '86400', '1', 'bx_podcasts_files2podcasts', 'id', 'author', 'views', '', '');


-- FAFORITES
INSERT INTO `sys_objects_favorite` (`name`, `table_track`, `table_lists`, `is_on`, `is_undo`, `is_public`, `base_url`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) VALUES 
('bx_podcasts', 'bx_podcasts_favorites_track', 'bx_podcasts_favorites_lists', '1', '1', '1', 'page.php?i=view-podcast&id={object_id}', 'bx_podcasts_podcasts', 'id', 'author', 'favorites', '', ''),
('bx_podcasts_media', 'bx_podcasts_fav_media_track', '', '1', '1', '1', 'page.php?i=view-podcast-media&id={object_id}', 'bx_podcasts_files2podcasts', 'id', 'author', 'favorites', '', '');


-- FEATURED
INSERT INTO `sys_objects_feature` (`name`, `module`, `is_on`, `is_undo`, `base_url`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_flag`, `class_name`, `class_file`) VALUES 
('bx_podcasts', 'bx_podcasts', '1', '1', 'page.php?i=view-podcast&id={object_id}', 'bx_podcasts_podcasts', 'id', 'author', 'featured', '', ''),
('bx_podcasts_media', 'bx_podcasts', '1', '1', 'page.php?i=view-podcast-media&id={object_id}', 'bx_podcasts_files2podcasts', 'id', '', 'featured', '', '');


-- CONTENT INFO
INSERT INTO `sys_objects_content_info` (`name`, `title`, `alert_unit`, `alert_action_add`, `alert_action_update`, `alert_action_delete`, `class_name`, `class_file`) VALUES
('bx_podcasts', '_bx_podcasts', 'bx_podcasts', 'added', 'edited', 'deleted', '', ''),
('bx_podcasts_media', '_bx_podcasts_media', 'bx_podcasts', 'media_added', '', 'media_deleted', 'BxPodcastsContentInfoMedia', 'modules/boonex/podcasts/classes/BxPodcastsContentInfoMedia.php'),
('bx_podcasts_cmts', '_bx_podcasts_cmts', 'bx_podcasts', 'commentPost', 'commentUpdated', 'commentRemoved', 'BxDolContentInfoCmts', ''),
('bx_podcasts_media_cmts', '_bx_podcasts_media_cmts', 'bx_podcasts_media', 'commentPost', 'commentUpdated', 'commentRemoved', 'BxDolContentInfoCmts', '');

INSERT INTO `sys_content_info_grids` (`object`, `grid_object`, `grid_field_id`, `condition`, `selection`) VALUES
('bx_podcasts', 'bx_podcasts_administration', 'id', '', ''),
('bx_podcasts', 'bx_podcasts_common', 'id', '', '');


-- SEARCH EXTENDED
INSERT INTO `sys_objects_search_extended` (`object`, `object_content_info`, `module`, `title`, `active`, `class_name`, `class_file`) VALUES
('bx_podcasts', 'bx_podcasts', 'bx_podcasts', '_bx_podcasts_search_extended', 1, '', ''),
('bx_podcasts_media', 'bx_podcasts_media', 'bx_podcasts', '_bx_podcasts_search_extended_media', 1, '', ''),
('bx_podcasts_cmts', 'bx_podcasts_cmts', 'bx_podcasts', '_bx_podcasts_search_extended_cmts', 1, 'BxTemplSearchExtendedCmts', ''),
('bx_podcasts_media_cmts', 'bx_podcasts_media_cmts', 'bx_podcasts', '_bx_podcasts_search_extended_media_cmts', 1, 'BxTemplSearchExtendedCmts', '');


-- STUDIO: page & widget
INSERT INTO `sys_std_pages`(`index`, `name`, `header`, `caption`, `icon`) VALUES
(3, 'bx_podcasts', '_bx_podcasts', '_bx_podcasts', 'bx_podcasts@modules/boonex/podcasts/|std-icon.svg');
SET @iPageId = LAST_INSERT_ID();

SET @iParentPageId = (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'home');
SET @iParentPageOrder = (SELECT MAX(`order`) FROM `sys_std_pages_widgets` WHERE `page_id` = @iParentPageId);
INSERT INTO `sys_std_widgets` (`page_id`, `module`, `type`, `url`, `click`, `icon`, `caption`, `cnt_notices`, `cnt_actions`) VALUES
(@iPageId, 'bx_podcasts', 'content', '{url_studio}module.php?name=bx_podcasts', '', 'bx_podcasts@modules/boonex/podcasts/|std-icon.svg', '_bx_podcasts', '', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_actions";s:6:"params";a:0:{}s:5:"class";s:18:"TemplStudioModules";}');
INSERT INTO `sys_std_pages_widgets` (`page_id`, `widget_id`, `order`) VALUES
(@iParentPageId, LAST_INSERT_ID(), IF(ISNULL(@iParentPageOrder), 1, @iParentPageOrder + 1));

