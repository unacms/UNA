-- TABLE: entries
CREATE TABLE IF NOT EXISTS `bx_guides_guides` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `author` int(11) NOT NULL,
  `added` int(11) NOT NULL,
  `changed` int(11) NOT NULL,
  `published` int(11) NOT NULL,
  `thumb` int(11) NOT NULL,
  `thumb_data` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `cat` int(11) NOT NULL,
  `multicat` text NOT NULL,
  `abstract` text NOT NULL,
  `text` mediumtext NOT NULL,
  `labels` text NOT NULL,
  `location` text NOT NULL,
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
  `allow_comments` tinyint(4) NOT NULL DEFAULT '1',
  `status` enum('active','awaiting','failed','hidden') NOT NULL DEFAULT 'active',
  `status_admin` enum('active','hidden','pending') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  FULLTEXT KEY `title_text` (`title`,`text`)
);

-- TABLE: storages & transcoders
CREATE TABLE IF NOT EXISTS `bx_guides_covers` (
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
  `dimensions` varchar(12) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remote_id` (`remote_id`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_files` (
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

CREATE TABLE IF NOT EXISTS `bx_guides_photos` (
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
  `dimensions` varchar(12) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remote_id` (`remote_id`)
);

-- TABLES: LINKS
CREATE TABLE IF NOT EXISTS `bx_guides_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `profile_id` int(10) unsigned NOT NULL,
  `media_id` int(11) NOT NULL DEFAULT '0',
  `url` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `text` text NOT NULL,
  `added` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `profile_id` (`profile_id`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_links2content` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `content_id` int(11) NOT NULL DEFAULT '0',
  `link_id` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `link` (`link_id`, `content_id`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_photos_resized` (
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

CREATE TABLE IF NOT EXISTS `bx_guides_videos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `profile_id` int(10) unsigned NOT NULL,
  `remote_id` varchar(128) NOT NULL,
  `path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `mime_type` varchar(128) NOT NULL,
  `ext` varchar(32) NOT NULL,
  `size` bigint(20) NOT NULL,
  `dimensions` varchar(12) NOT NULL,
  `added` int(11) NOT NULL,
  `modified` int(11) NOT NULL,
  `private` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remote_id` (`remote_id`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_videos_resized` (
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

CREATE TABLE IF NOT EXISTS `bx_guides_sounds` (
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

CREATE TABLE IF NOT EXISTS `bx_guides_sounds_resized` (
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

-- TABLE: comments
CREATE TABLE IF NOT EXISTS `bx_guides_cmts` (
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

CREATE TABLE IF NOT EXISTS `bx_guides_cmts_notes` (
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

-- TABLE: votes
CREATE TABLE IF NOT EXISTS `bx_guides_votes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `count` int(11) NOT NULL default '0',
  `sum` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_votes_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `author_nip` int(11) unsigned NOT NULL default '0',
  `value` tinyint(4) NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`, `author_nip`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_reactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `reaction` varchar(32) NOT NULL default '',
  `count` int(11) NOT NULL default '0',
  `sum` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `reaction` (`object_id`, `reaction`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_reactions_track` (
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
CREATE TABLE `bx_guides_views_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `viewer_id` int(11) NOT NULL default '0',
  `viewer_nip` int(11) unsigned NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `id` (`object_id`,`viewer_id`,`viewer_nip`)
);

-- TABLE: metas
CREATE TABLE `bx_guides_meta_keywords` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(10) unsigned NOT NULL,
  `keyword` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `object_id` (`object_id`),
  KEY `keyword` (`keyword`)
);

CREATE TABLE `bx_guides_meta_mentions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(10) unsigned NOT NULL,
  `profile_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `object_id` (`object_id`),
  KEY `profile_id` (`profile_id`)
);

CREATE TABLE `bx_guides_meta_locations` (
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

-- TABLE: reports
CREATE TABLE IF NOT EXISTS `bx_guides_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `count` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_reports_track` (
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
CREATE TABLE `bx_guides_favorites_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `list_id` int(11) NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `id` (`object_id`,`author_id`)
);

CREATE TABLE `bx_guides_favorites_lists` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `author_id` int(11) NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  `allow_view_favorite_list_to` varchar(16) NOT NULL DEFAULT '3',
   PRIMARY KEY (`id`)
);

-- TABLE: scores
CREATE TABLE IF NOT EXISTS `bx_guides_scores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `count_up` int(11) NOT NULL default '0',
  `count_down` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_scores_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `author_nip` int(11) unsigned NOT NULL default '0',
  `type` varchar(8) NOT NULL default '',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`, `author_nip`)
);

-- TABLE: polls
CREATE TABLE IF NOT EXISTS `bx_guides_polls` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `author_id` int(11) NOT NULL default '0',
  `content_id` int(11) NOT NULL default '0',
  `text` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `content_id` (`content_id`),
  FULLTEXT KEY `search_fields` (`text`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_polls_answers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `poll_id` int(11) unsigned NOT NULL default '0',
  `title` varchar(255) NOT NULL,
  `rate` float NOT NULL default '0',
  `votes` int(11) NOT NULL default '0',
  `order` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `poll_id` (`poll_id`),
  FULLTEXT KEY `title` (`title`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_polls_answers_votes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `count` int(11) NOT NULL default '0',
  `sum` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `object_id` (`object_id`)
);

CREATE TABLE IF NOT EXISTS `bx_guides_polls_answers_votes_track` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `object_id` int(11) NOT NULL default '0',
  `author_id` int(11) NOT NULL default '0',
  `author_nip` int(11) unsigned NOT NULL default '0',
  `value` tinyint(4) NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  PRIMARY KEY (`id`),
  KEY `vote` (`object_id`, `author_nip`)
);

-- STORAGES & TRANSCODERS
SET @sStorageEngine = (SELECT `value` FROM `sys_options` WHERE `name` = 'sys_storage_default');

INSERT INTO `sys_objects_storage` (`object`, `engine`, `params`, `token_life`, `cache_control`, `levels`, `table_files`, `ext_mode`, `ext_allow`, `ext_deny`, `quota_size`, `current_size`, `quota_number`, `current_number`, `max_file_size`, `ts`) VALUES
('bx_guides_covers', @sStorageEngine, '', 360, 2592000, 3, 'bx_guides_covers', 'allow-deny', '{image}', '', 0, 0, 0, 0, 0, 0),

('bx_guides_photos', @sStorageEngine, '', 360, 2592000, 3, 'bx_guides_photos', 'allow-deny', '{image}', '', 0, 0, 0, 0, 0, 0),
('bx_guides_photos_resized', @sStorageEngine, '', 360, 2592000, 3, 'bx_guides_photos_resized', 'allow-deny', '{image}', '', 0, 0, 0, 0, 0, 0),

('bx_guides_videos', @sStorageEngine, '', 360, 2592000, 3, 'bx_guides_videos', 'allow-deny', '{video}', '', 0, 0, 0, 0, 0, 0),
('bx_guides_videos_resized', @sStorageEngine, '', 360, 2592000, 3, 'bx_guides_videos_resized', 'allow-deny', '{imagevideo}', '', 0, 0, 0, 0, 0, 0),

('bx_guides_sounds', @sStorageEngine, '', 360, 2592000, 3, 'bx_guides_sounds', 'allow-deny', '{audio}', '', 0, 0, 0, 0, 0, 0),
('bx_guides_sounds_resized', @sStorageEngine, '', 360, 2592000, 3, 'bx_guides_sounds_resized', 'allow-deny', '{audio}', '', 0, 0, 0, 0, 0, 0),

('bx_guides_files', @sStorageEngine, '', 360, 2592000, 3, 'bx_guides_files', 'deny-allow', '', '{dangerous}', 0, 0, 0, 0, 0, 0);

INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_preview', 'bx_guides_photos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_covers";}', 'no', '1', '2592000', '0', '', ''),
('bx_guides_miniature', 'bx_guides_photos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_covers";}', 'no', '1', '2592000', '0', '', ''),
('bx_guides_gallery', 'bx_guides_photos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_covers";}', 'no', '1', '2592000', '0', '', ''),
('bx_guides_cover', 'bx_guides_photos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_covers";}', 'no', '1', '2592000', '0', '', ''),

('bx_guides_preview_photos', 'bx_guides_photos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_photos";}', 'no', '1', '2592000', '0', '', ''),
('bx_guides_miniature_photos', 'bx_guides_photos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_photos";}', 'no', '1', '2592000', '0', '', ''),
('bx_guides_gallery_photos', 'bx_guides_photos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_photos";}', 'no', '1', '2592000', '0', '', ''),
('bx_guides_view_photos', 'bx_guides_photos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_photos";}', 'no', '1', '2592000', '0', '', ''),

('bx_guides_videos_poster', 'bx_guides_videos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_videos";}', 'no', '0', '0', '0', 'BxDolTranscoderVideo', ''),
('bx_guides_videos_poster_preview', 'bx_guides_videos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_videos";}', 'no', '0', '0', '0', 'BxDolTranscoderVideo', ''),
('bx_guides_videos_mp4', 'bx_guides_videos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_videos";}', 'no', '0', '0', '0', 'BxDolTranscoderVideo', ''),
('bx_guides_videos_mp4_hd', 'bx_guides_videos_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_videos";}', 'no', '0', '0', '0', 'BxDolTranscoderVideo', ''),

('bx_guides_sounds_mp3', 'bx_guides_sounds_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_guides_sounds";}', 'no', '0', '0', '0', 'BxDolTranscoderAudio', ''),

('bx_guides_preview_files', 'bx_guides_photos_resized', 'Storage', 'a:1:{s:6:"object";s:15:"bx_guides_files";}', 'no', '1', '2592000', '0', '', ''),
('bx_guides_gallery_files', 'bx_guides_photos_resized', 'Storage', 'a:1:{s:6:"object";s:15:"bx_guides_files";}', 'no', '1', '2592000', '0', '', '');

INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`) VALUES
('bx_guides_preview', 'Resize', 'a:3:{s:1:"w";s:3:"300";s:1:"h";s:3:"200";s:11:"crop_resize";s:1:"1";}', '0'),
('bx_guides_miniature', 'Resize', 'a:1:{s:1:"w";s:3:"300";}', '0'),
('bx_guides_gallery', 'Resize', 'a:1:{s:1:"w";s:3:"500";}', '0'),
('bx_guides_cover', 'Resize', 'a:1:{s:1:"w";s:4:"1200";}', '0'),

('bx_guides_preview_photos', 'Resize', 'a:3:{s:1:"w";s:3:"300";s:1:"h";s:3:"200";s:11:"crop_resize";s:1:"1";}', '0'),
('bx_guides_miniature_photos', 'Resize', 'a:4:{s:1:"w";s:3:"300";s:1:"h";s:3:"300";s:13:"square_resize";s:1:"1";s:10:"force_type";s:3:"jpg";}', '0'),
('bx_guides_gallery_photos', 'Resize', 'a:4:{s:1:"w";s:3:"600";s:1:"h";s:3:"600";s:13:"square_resize";s:1:"1";s:10:"force_type";s:3:"jpg";}', '0'),
('bx_guides_view_photos', 'Resize',  'a:2:{s:1:"w";s:4:"1200";s:1:"h";s:4:"1200";}', '0'),

('bx_guides_videos_poster_preview', 'Resize', 'a:3:{s:1:"w";s:3:"300";s:1:"h";s:3:"200";s:13:"square_resize";s:1:"1";}', 10),
('bx_guides_videos_poster_preview', 'Poster', 'a:2:{s:1:"h";s:3:"480";s:10:"force_type";s:3:"jpg";}', 0),
('bx_guides_videos_poster', 'Poster', 'a:2:{s:1:"h";s:3:"318";s:10:"force_type";s:3:"jpg";}', 0),
('bx_guides_videos_mp4', 'Mp4', 'a:2:{s:1:"h";s:3:"318";s:10:"force_type";s:3:"mp4";}', 0),
('bx_guides_videos_mp4_hd', 'Mp4', 'a:3:{s:1:"h";s:3:"720";s:13:"video_bitrate";s:4:"1536";s:10:"force_type";s:3:"mp4";}', 0),

('bx_guides_sounds_mp3', 'Mp3', 'a:0:{}', 0),

('bx_guides_preview_files', 'Resize', 'a:3:{s:1:"w";s:3:"300";s:1:"h";s:3:"200";s:11:"crop_resize";s:1:"1";}', '0'),
('bx_guides_gallery_files', 'Resize', 'a:4:{s:1:"w";s:3:"600";s:1:"h";s:3:"600";s:13:"square_resize";s:1:"1";s:10:"force_type";s:3:"jpg";}', '0');


-- FORMS: entry (post)
INSERT INTO `sys_objects_form`(`object`, `module`, `title`, `action`, `form_attrs`, `table`, `key`, `uri`, `uri_title`, `submit_name`, `params`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides', 'bx_guides', '_bx_guides_form_entry', '', 'a:1:{s:7:"enctype";s:19:"multipart/form-data";}', 'bx_guides_guides', 'id', '', '', 'a:2:{i:0;s:9:"do_submit";i:1;s:10:"do_publish";}', '', 0, 1, 'BxGuidesFormEntry', 'modules/boonex/guides/classes/BxGuidesFormEntry.php');

INSERT INTO `sys_form_displays`(`object`, `display_name`, `module`, `view_mode`, `title`) VALUES
('bx_guides', 'bx_guides_entry_add', 'bx_guides', 0, '_bx_guides_form_entry_display_add'),
('bx_guides', 'bx_guides_entry_delete', 'bx_guides', 0, '_bx_guides_form_entry_display_delete'),
('bx_guides', 'bx_guides_entry_edit', 'bx_guides', 0, '_bx_guides_form_entry_display_edit'),
('bx_guides', 'bx_guides_entry_view', 'bx_guides', 1, '_bx_guides_form_entry_display_view');

INSERT INTO `sys_form_inputs`(`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) VALUES
('bx_guides', 'bx_guides', 'cf', '1', '#!sys_content_filter', 0, 'select', '_sys_form_entry_input_sys_cf', '_sys_form_entry_input_cf', '', 0, 0, 0, '', '', '', '', '', '', 'Int', '', 1, 0),
('bx_guides', 'bx_guides', 'allow_view_to', '', '', 0, 'custom', '_bx_guides_form_entry_input_sys_allow_view_to', '_bx_guides_form_entry_input_allow_view_to', '', 1, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'delete_confirm', 1, '', 0, 'checkbox', '_bx_guides_form_entry_input_sys_delete_confirm', '_bx_guides_form_entry_input_delete_confirm', '_bx_guides_form_entry_input_delete_confirm_info', 1, 0, 0, '', '', '', 'Avail', '', '_bx_guides_form_entry_input_delete_confirm_error', '', '', 1, 0),
('bx_guides', 'bx_guides', 'do_publish', '_bx_guides_form_entry_input_do_publish', '', 0, 'submit', '_bx_guides_form_entry_input_sys_do_publish', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'do_submit', '_bx_guides_form_entry_input_do_submit', '', 0, 'submit', '_bx_guides_form_entry_input_sys_do_submit', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'do_cancel', '_sys_form_input_cancel', '', 0, 'button', '_sys_form_input_sys_cancel', '', '', 0, 0, 0, 'a:2:{s:7:"onclick";s:41:"window.open(''{edit_cancel_url}'', ''_self'')";s:5:"class";s:22:"bx-def-margin-sec-left";}', '', '', '', '', '', '', '', 0, 0),
('bx_guides', 'bx_guides', 'controls', '', 'do_submit,do_cancel', 0, 'input_set', '_sys_form_input_sys_controls', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0),
('bx_guides', 'bx_guides', 'location', '', '', 0, 'location', '_sys_form_input_sys_location', '_sys_form_input_location', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'covers', 'a:1:{i:0;s:15:"bx_guides_html5";}', 'a:1:{s:15:"bx_guides_html5";s:25:"_sys_uploader_html5_title";}', 0, 'files', '_bx_guides_form_entry_input_sys_covers', '_bx_guides_form_entry_input_covers', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'pictures', 'a:1:{i:0;s:22:"bx_guides_photos_html5";}', 'a:1:{s:22:"bx_guides_photos_html5";s:25:"_sys_uploader_html5_title";}', 0, 'files', '_bx_guides_form_entry_input_sys_pictures', '_bx_guides_form_entry_input_pictures', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'videos', 'a:2:{i:0;s:22:"bx_guides_videos_html5";i:1;s:29:"bx_guides_videos_record_video";}', 'a:2:{s:22:"bx_guides_videos_html5";s:25:"_sys_uploader_html5_title";s:29:"bx_guides_videos_record_video";s:32:"_sys_uploader_record_video_title";}', 0, 'files', '_bx_guides_form_entry_input_sys_videos', '_bx_guides_form_entry_input_videos', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'link', '', '', 0, 'custom', '_bx_guides_form_post_input_sys_link', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'sounds', 'a:1:{i:0;s:22:"bx_guides_sounds_html5";}', 'a:1:{s:22:"bx_guides_sounds_html5";s:25:"_sys_uploader_html5_title";}', 0, 'files', '_bx_guides_form_entry_input_sys_sounds', '_bx_guides_form_entry_input_sounds', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'files', 'a:1:{i:0;s:21:"bx_guides_files_html5";}', 'a:1:{s:21:"bx_guides_files_html5";s:25:"_sys_uploader_html5_title";}', 0, 'files', '_bx_guides_form_entry_input_sys_files', '_bx_guides_form_entry_input_files', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'polls', '', '', 0, 'custom', '_bx_guides_form_entry_input_sys_polls', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'abstract', '', '', 0, 'textarea', '_bx_guides_form_entry_input_sys_abstract', '_bx_guides_form_entry_input_abstract', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0),
('bx_guides', 'bx_guides', 'text', '', '', 0, 'textarea', '_bx_guides_form_entry_input_sys_text', '_bx_guides_form_entry_input_text', '_bx_guides_section_hint', 1, 0, 2, '', '', '', 'Avail', '', '_bx_guides_form_entry_input_text_err', 'XssHtml', '', 1, 0),
('bx_guides', 'bx_guides', 'title', '', '', 0, 'text', '_bx_guides_form_entry_input_sys_title', '_bx_guides_form_entry_input_title', '', 1, 0, 0, '', '', '', 'Length', 'a:2:{s:3:"min";i:3;s:3:"max";i:160;}', '_bx_guides_form_entry_input_title_err', 'Xss', '', 1, 0),
('bx_guides', 'bx_guides', 'cat', '', '#!bx_guides_cats', 0, 'select', '_bx_guides_form_entry_input_sys_cat', '_bx_guides_form_entry_input_cat', '', 1, 0, 0, '', '', '', 'avail', '', '_bx_guides_form_entry_input_cat_err', 'Xss', '', 1, 0),
('bx_guides', 'bx_guides', 'multicat', '', '', 0, 'custom', '_bx_guides_form_entry_input_sys_multicat', '_bx_guides_form_entry_input_multicat', '', 1, 0, 0, '', '', '', 'avail', '', '_bx_guides_form_entry_input_multicat_err', 'Xss', '', 1, 0),
('bx_guides', 'bx_guides', 'added', '', '', 0, 'datetime', '_bx_guides_form_entry_input_sys_date_added', '_bx_guides_form_entry_input_date_added', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'changed', '', '', 0, 'datetime', '_bx_guides_form_entry_input_sys_date_changed', '_bx_guides_form_entry_input_date_changed', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'published', '', '', 0, 'datetime', '_bx_guides_form_entry_input_sys_date_published', '_bx_guides_form_entry_input_date_published', '_bx_guides_form_entry_input_date_published_info', 0, 0, 0, '', '', '', '', '', '', 'DateTimeTs', '', 1, 0),
('bx_guides', 'bx_guides', 'attachments', '', '', 0, 'custom', '_bx_guides_form_entry_input_sys_attachments', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'labels', '', '', 0, 'custom', '_sys_form_input_sys_labels', '_sys_form_input_labels', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'anonymous', '', '', 0, 'switcher', '_sys_form_input_sys_anonymous', '_sys_form_input_anonymous', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('bx_guides', 'bx_guides', 'allow_comments', '1', '', 1, 'switcher', '_bx_guides_form_entry_input_sys_allow_comments', '_bx_guides_form_entry_input_allow_comments', '', 0, 0, 0, '', '', '', '', '', '', 'Int', '', 1, 0);



INSERT INTO `sys_form_display_inputs`(`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) VALUES
('bx_guides_entry_add', 'delete_confirm', 2147483647, 0, 1),
('bx_guides_entry_add', 'covers', 2147483647, 1, 2),
('bx_guides_entry_add', 'title', 2147483647, 1, 3),
('bx_guides_entry_add', 'cat', 2147483647, 1, 4),
('bx_guides_entry_add', 'abstract', 2147483647, 1, 5),
('bx_guides_entry_add', 'text', 2147483647, 1, 6),
('bx_guides_entry_add', 'attachments', 2147483647, 1, 7),
('bx_guides_entry_add', 'link', 2147483647, 1, 8),
('bx_guides_entry_add', 'pictures', 2147483647, 1, 9),
('bx_guides_entry_add', 'videos', 2147483647, 1, 10),
('bx_guides_entry_add', 'sounds', 2147483647, 1, 11),
('bx_guides_entry_add', 'files', 2147483647, 1, 12),
('bx_guides_entry_add', 'polls', 2147483647, 1, 13),
('bx_guides_entry_add', 'allow_view_to', 2147483647, 1, 14),
('bx_guides_entry_add', 'cf', 2147483647, 1, 15),
('bx_guides_entry_add', 'location', 2147483647, 1, 16),
('bx_guides_entry_add', 'published', 192, 0, 17),
('bx_guides_entry_add', 'allow_comments', 192, 1, 18),
('bx_guides_entry_add', 'do_publish', 2147483647, 1, 19),

('bx_guides_entry_delete', 'delete_confirm', 2147483647, 1, 1),
('bx_guides_entry_delete', 'do_submit', 2147483647, 1, 2),

('bx_guides_entry_edit', 'do_publish', 2147483647, 0, 1),
('bx_guides_entry_edit', 'delete_confirm', 2147483647, 0, 2),
('bx_guides_entry_edit', 'title', 2147483647, 1, 3),
('bx_guides_entry_edit', 'cat', 2147483647, 1, 4),
('bx_guides_entry_edit', 'abstract', 2147483647, 1, 5),
('bx_guides_entry_edit', 'text', 2147483647, 1, 6),
('bx_guides_entry_edit', 'attachments', 2147483647, 1, 7),
('bx_guides_entry_edit', 'link', 2147483647, 1, 8),
('bx_guides_entry_edit', 'pictures', 2147483647, 1, 9),
('bx_guides_entry_edit', 'videos', 2147483647, 1, 10),
('bx_guides_entry_edit', 'sounds', 2147483647, 1, 11),
('bx_guides_entry_edit', 'files', 2147483647, 1, 12),
('bx_guides_entry_edit', 'polls', 2147483647, 1, 13),
('bx_guides_entry_edit', 'covers', 2147483647, 1, 14),
('bx_guides_entry_edit', 'allow_view_to', 2147483647, 1, 15),
('bx_guides_entry_edit', 'cf', 2147483647, 1, 16),
('bx_guides_entry_edit', 'location', 2147483647, 1, 17),
('bx_guides_entry_edit', 'allow_comments', 192, 1, 18),
('bx_guides_entry_edit', 'published', 192, 0, 19),
('bx_guides_entry_edit', 'controls', 2147483647, 1, 20),
('bx_guides_entry_edit', 'do_submit', 2147483647, 1, 21),
('bx_guides_entry_edit', 'do_cancel', 2147483647, 1, 22),

('bx_guides_entry_view', 'cat', 2147483647, 1, 1),
('bx_guides_entry_view', 'added', 2147483647, 1, 2),
('bx_guides_entry_view', 'changed', 2147483647, 1, 3),
('bx_guides_entry_view', 'published', 192, 1, 4);

-- FORMS: poll
INSERT INTO `sys_objects_form` (`object`, `module`, `title`, `action`, `form_attrs`, `submit_name`, `table`, `key`, `uri`, `uri_title`, `params`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_poll', 'bx_guides', '_bx_guides_form_poll', '', '', 'do_submit', 'bx_guides_polls', 'id', '', '', 'a:1:{s:14:"checker_helper";s:29:"BxGuidesFormPollCheckerHelper";}', 0, 1, 'BxGuidesFormPoll', 'modules/boonex/guides/classes/BxGuidesFormPoll.php');

INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`) VALUES
('bx_guides_poll_add', 'bx_guides', 'bx_guides_poll', '_bx_guides_form_poll_display_add', 0);

INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) VALUES
('bx_guides_poll', 'bx_guides', 'text', '', '', 0, 'text', '_bx_guides_form_poll_input_sys_text', '_bx_guides_form_poll_input_text', '', 1, 0, 0, '', '', '', 'Avail', '', '_bx_guides_form_poll_input_text_err', 'Xss', '', 1, 0),
('bx_guides_poll', 'bx_guides', 'answers', '', '', 0, 'custom', '_bx_guides_form_poll_input_sys_answers', '_bx_guides_form_poll_input_answers', '', 1, 0, 0, '', '', '', 'AvailAnswers', '', '_bx_guides_form_poll_input_answers_err', '', '', 1, 0),
('bx_guides_poll', 'bx_guides', 'controls', '', 'do_submit,do_cancel', 0, 'input_set', '', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0),
('bx_guides_poll', 'bx_guides', 'do_submit', '_bx_guides_form_poll_input_do_submit', '', 0, 'submit', '_bx_guides_form_poll_input_sys_do_submit', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0),
('bx_guides_poll', 'bx_guides', 'do_cancel', '_bx_guides_form_poll_input_do_cancel', '', 0, 'button', '_bx_guides_form_poll_input_do_cancel', '', '', 0, 0, 0, 'a:2:{s:7:"onclick";s:45:"$(''.bx-popup-applied:visible'').dolPopupHide()";s:5:"class";s:22:"bx-def-margin-sec-left";}', '', '', '', '', '', '', '', 0, 0);

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) VALUES
('bx_guides_poll_add', 'text', 2147483647, 1, 1),
('bx_guides_poll_add', 'answers', 2147483647, 1, 2),
('bx_guides_poll_add', 'controls', 2147483647, 1, 3),
('bx_guides_poll_add', 'do_submit', 2147483647, 1, 4),
('bx_guides_poll_add', 'do_cancel', 2147483647, 1, 5);

-- Forms -> Attach link
INSERT INTO `sys_objects_form` (`object`, `module`, `title`, `action`, `form_attrs`, `submit_name`, `table`, `key`, `uri`, `uri_title`, `params`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_guides_attach_link', 'bx_guides', '_bx_guides_form_attach_link', '', '', 'do_submit', 'bx_guides_links', 'id', '', '', '', 0, 1, '', '');

INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`) VALUES
('bx_guides_attach_link_add', 'bx_guides', 'bx_guides_attach_link', '_bx_guides_form_attach_link_display_add', 0);

INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) VALUES
('bx_guides_attach_link', 'bx_guides', 'content_id', '0', '', 0, 'hidden', '_bx_guides_form_attach_link_input_sys_content_id', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0),
('bx_guides_attach_link', 'bx_guides', 'url', '', '', 0, 'text', '_bx_guides_form_attach_link_input_sys_url', '_bx_guides_form_attach_link_input_url', '', 0, 0, 0, '', '', '', 'Preg', 'a:1:{s:4:"preg";s:0:"";}', '_bx_guides_form_attach_link_input_url_err', '', '', 0, 0),
('bx_guides_attach_link', 'bx_guides', 'controls', '', 'do_submit,do_cancel', 0, 'input_set', '', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0),
('bx_guides_attach_link', 'bx_guides', 'do_submit', '_bx_guides_form_attach_link_input_do_submit', '', 0, 'submit', '_bx_guides_form_attach_link_input_sys_do_submit', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0),
('bx_guides_attach_link', 'bx_guides', 'do_cancel', '_bx_guides_form_attach_link_input_do_cancel', '', 0, 'button', '_bx_guides_form_attach_link_input_do_cancel', '', '', 0, 0, 0, 'a:2:{s:7:"onclick";s:45:"$(''.bx-popup-applied:visible'').dolPopupHide()";s:5:"class";s:22:"bx-def-margin-sec-left";}', '', '', '', '', '', '', '', 0, 0);

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) VALUES
('bx_guides_attach_link_add', 'content_id', 2147483647, 1, 1),
('bx_guides_attach_link_add', 'url', 2147483647, 1, 2),
('bx_guides_attach_link_add', 'controls', 2147483647, 1, 3),
('bx_guides_attach_link_add', 'do_submit', 2147483647, 1, 4),
('bx_guides_attach_link_add', 'do_cancel', 2147483647, 1, 5);

-- PRE-VALUES
INSERT INTO `sys_form_pre_lists`(`key`, `title`, `module`, `use_for_sets`) VALUES
('bx_guides_cats', '_bx_guides_pre_lists_cats', 'bx_guides', '0');

INSERT INTO `sys_form_pre_values`(`Key`, `Value`, `Order`, `LKey`, `LKey2`) VALUES
('bx_guides_cats', '', 0, '_sys_please_select', ''),
('bx_guides_cats', '1', 1, '_bx_guides_cat_Animals_Pets', ''),
('bx_guides_cats', '2', 2, '_bx_guides_cat_Architecture', ''),
('bx_guides_cats', '3', 3, '_bx_guides_cat_Art', ''),
('bx_guides_cats', '4', 4, '_bx_guides_cat_Cars_Motorcycles', ''),
('bx_guides_cats', '5', 5, '_bx_guides_cat_Celebrities', ''),
('bx_guides_cats', '6', 6, '_bx_guides_cat_Design', ''),
('bx_guides_cats', '7', 7, '_bx_guides_cat_DIY_Crafts', ''),
('bx_guides_cats', '8', 8, '_bx_guides_cat_Education', ''),
('bx_guides_cats', '9', 9, '_bx_guides_cat_Film_Music_Books', ''),
('bx_guides_cats', '10', 10, '_bx_guides_cat_Food_Drink', ''),
('bx_guides_cats', '11', 11, '_bx_guides_cat_Gardening', ''),
('bx_guides_cats', '12', 12, '_bx_guides_cat_Geek', ''),
('bx_guides_cats', '13', 13, '_bx_guides_cat_Hair_Beauty', ''),
('bx_guides_cats', '14', 14, '_bx_guides_cat_Health_Fitness', ''),
('bx_guides_cats', '15', 15, '_bx_guides_cat_History', ''),
('bx_guides_cats', '16', 16, '_bx_guides_cat_Holidays_Events', ''),
('bx_guides_cats', '17', 17, '_bx_guides_cat_Home_Decor', ''),
('bx_guides_cats', '18', 18, '_bx_guides_cat_Humor', ''),
('bx_guides_cats', '19', 19, '_bx_guides_cat_Illustrations_Posters', ''),
('bx_guides_cats', '20', 20, '_bx_guides_cat_Kids_Parenting', ''),
('bx_guides_cats', '21', 21, '_bx_guides_cat_Mens_Fashion', ''),
('bx_guides_cats', '22', 22, '_bx_guides_cat_Outdoors', ''),
('bx_guides_cats', '23', 23, '_bx_guides_cat_Photography', ''),
('bx_guides_cats', '24', 24, '_bx_guides_cat_Products', ''),
('bx_guides_cats', '25', 25, '_bx_guides_cat_Quotes', ''),
('bx_guides_cats', '26', 26, '_bx_guides_cat_Science_Nature', ''),
('bx_guides_cats', '27', 27, '_bx_guides_cat_Sports', ''),
('bx_guides_cats', '28', 28, '_bx_guides_cat_Tattoos', ''),
('bx_guides_cats', '29', 29, '_bx_guides_cat_Technology', ''),
('bx_guides_cats', '30', 30, '_bx_guides_cat_Travel', ''),
('bx_guides_cats', '31', 31, '_bx_guides_cat_Weddings', ''),
('bx_guides_cats', '32', 32, '_bx_guides_cat_Womens_Fashion', '');

-- COMMENTS
INSERT INTO `sys_objects_cmts` (`Name`, `Module`, `Table`, `CharsPostMin`, `CharsPostMax`, `CharsDisplayMax`, `Html`, `PerView`, `PerViewReplies`, `BrowseType`, `IsBrowseSwitch`, `PostFormPosition`, `NumberOfLevels`, `IsDisplaySwitch`, `IsRatable`, `ViewingThreshold`, `IsOn`, `RootStylePrefix`, `BaseUrl`, `ObjectVote`, `TriggerTable`, `TriggerFieldId`, `TriggerFieldAuthor`, `TriggerFieldTitle`, `TriggerFieldComments`, `ClassName`, `ClassFile`) VALUES
('bx_guides', 'bx_guides', 'bx_guides_cmts', 1, 5000, 1000, 3, 5, 3, 'tail', 1, 'bottom', 1, 1, 1, -3, 1, 'cmt', 'page.php?i=view-guide&id={object_id}', '', 'bx_guides_guides', 'id', 'author', 'title', 'comments', '', ''),
('bx_guides_notes', 'bx_guides', 'bx_guides_cmts_notes', 1, 5000, 1000, 0, 5, 3, 'tail', 1, 'bottom', 1, 1, 1, -3, 1, 'cmt', 'page.php?i=view-guide&id={object_id}', '', 'bx_guides_guides', 'id', 'author', 'title', '', 'BxTemplCmtsNotes', '');

-- VOTES
INSERT INTO `sys_objects_vote` (`Name`, `Module`, `TableMain`, `TableTrack`, `PostTimeout`, `MinValue`, `MaxValue`, `IsUndo`, `IsOn`, `TriggerTable`, `TriggerFieldId`, `TriggerFieldAuthor`, `TriggerFieldRate`, `TriggerFieldRateCount`, `ClassName`, `ClassFile`) VALUES
('bx_guides', 'bx_guides', 'bx_guides_votes', 'bx_guides_votes_track', '604800', '1', '1', '0', '1', 'bx_guides_guides', 'id', 'author', 'rate', 'votes', '', ''),
('bx_guides_reactions', 'bx_guides', 'bx_guides_reactions', 'bx_guides_reactions_track', '604800', '1', '1', '1', '1', 'bx_guides_guides', 'id', 'author', 'rrate', 'rvotes', 'BxTemplVoteReactions', ''),
('bx_guides_poll_answers', 'bx_guides', 'bx_guides_polls_answers_votes', 'bx_guides_polls_answers_votes_track', '604800', '1', '1', '0', '1', 'bx_guides_polls_answers', 'id', '', 'rate', 'votes', 'BxGuidesVotePollAnswers', 'modules/boonex/guides/classes/BxGuidesVotePollAnswers.php');

-- SCORES
INSERT INTO `sys_objects_score` (`name`, `module`, `table_main`, `table_track`, `post_timeout`, `is_on`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_score`, `trigger_field_cup`, `trigger_field_cdown`, `class_name`, `class_file`) VALUES
('bx_guides', 'bx_guides', 'bx_guides_scores', 'bx_guides_scores_track', '604800', '0', 'bx_guides_guides', 'id', 'author', 'score', 'sc_up', 'sc_down', '', '');

-- REPORTS
INSERT INTO `sys_objects_report` (`name`, `module`, `table_main`, `table_track`, `is_on`, `base_url`, `object_comment`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) VALUES
('bx_guides', 'bx_guides', 'bx_guides_reports', 'bx_guides_reports_track', '1', 'page.php?i=view-guide&id={object_id}', 'bx_guides_notes', 'bx_guides_guides', 'id', 'author', 'reports', '', '');

-- VIEWS
INSERT INTO `sys_objects_view` (`name`, `module`, `table_track`, `period`, `is_on`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) VALUES
('bx_guides', 'bx_guides', 'bx_guides_views_track', '86400', '1', 'bx_guides_guides', 'id', 'author', 'views', '', '');

-- FAVORITES
INSERT INTO `sys_objects_favorite` (`name`, `table_track`, `table_lists`, `is_on`, `is_undo`, `is_public`, `base_url`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_count`, `class_name`, `class_file`) VALUES
('bx_guides', 'bx_guides_favorites_track', 'bx_guides_favorites_lists', '1', '1', '1', 'page.php?i=view-guide&id={object_id}', 'bx_guides_guides', 'id', 'author', 'favorites', '', '');

-- FEATURED
INSERT INTO `sys_objects_feature` (`name`, `module`, `is_on`, `is_undo`, `base_url`, `trigger_table`, `trigger_field_id`, `trigger_field_author`, `trigger_field_flag`, `class_name`, `class_file`) VALUES
('bx_guides', 'bx_guides', '1', '1', 'page.php?i=view-guide&id={object_id}', 'bx_guides_guides', 'id', 'author', 'featured', '', '');

-- CONTENT INFO
INSERT INTO `sys_objects_content_info` (`name`, `title`, `alert_unit`, `alert_action_add`, `alert_action_update`, `alert_action_delete`, `class_name`, `class_file`) VALUES
('bx_guides', '_bx_guides', 'bx_guides', 'added', 'edited', 'deleted', '', ''),
('bx_guides_cmts', '_bx_guides_cmts', 'bx_guides', 'commentPost', 'commentUpdated', 'commentRemoved', 'BxDolContentInfoCmts', '');

INSERT INTO `sys_content_info_grids` (`object`, `grid_object`, `grid_field_id`, `condition`, `selection`) VALUES
('bx_guides', 'bx_guides_administration', 'id', '', ''),
('bx_guides', 'bx_guides_common', 'id', '', '');

-- SEARCH EXTENDED
INSERT INTO `sys_objects_search_extended` (`object`, `object_content_info`, `module`, `title`, `active`, `class_name`, `class_file`) VALUES
('bx_guides', 'bx_guides', 'bx_guides', '_bx_guides_search_extended', 1, '', ''),
('bx_guides_cmts', 'bx_guides_cmts', 'bx_guides', '_bx_guides_search_extended_cmts', 1, 'BxTemplSearchExtendedCmts', '');

-- STUDIO: page & widget
INSERT INTO `sys_std_pages`(`index`, `name`, `header`, `caption`, `icon`) VALUES
(3, 'bx_guides', '_bx_guides', '_bx_guides', 'bx_guides@modules/boonex/guides/|std-icon.svg');
SET @iPageId = LAST_INSERT_ID();

SET @iParentPageId = (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'home');
SET @iParentPageOrder = (SELECT MAX(`order`) FROM `sys_std_pages_widgets` WHERE `page_id` = @iParentPageId);
INSERT INTO `sys_std_widgets` (`page_id`, `module`, `type`, `url`, `click`, `icon`, `caption`, `cnt_notices`, `cnt_actions`) VALUES
(@iPageId, 'bx_guides', 'content', '{url_studio}module.php?name=bx_guides', '', 'bx_guides@modules/boonex/guides/|std-icon.svg', '_bx_guides', '', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_actions";s:6:"params";a:0:{}s:5:"class";s:18:"TemplStudioModules";}');
INSERT INTO `sys_std_pages_widgets` (`page_id`, `widget_id`, `order`) VALUES
(@iParentPageId, LAST_INSERT_ID(), IF(ISNULL(@iParentPageOrder), 1, @iParentPageOrder + 1));

CREATE TABLE IF NOT EXISTS `bx_guides_progress` (
  `guide_id` int unsigned NOT NULL,
  `profile_id` int unsigned NOT NULL,
  `revision` int unsigned NOT NULL,
  `percent` tinyint unsigned NOT NULL,
  PRIMARY KEY (`guide_id`, `profile_id`),
  KEY `profile_id` (`profile_id`)
);
