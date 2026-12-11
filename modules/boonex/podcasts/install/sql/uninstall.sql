
-- TABLES
DROP TABLE IF EXISTS `bx_podcasts_podcasts`, `bx_podcasts_files`, `bx_podcasts_photos_resized`, `bx_podcasts_sounds_resized`, `bx_podcasts_files2podcasts`, `bx_podcasts_cmts`, `bx_podcasts_cmts_notes`, `bx_podcasts_cmts_media`, `bx_podcasts_votes`, `bx_podcasts_votes_track`, `bx_podcasts_votes_media`, `bx_podcasts_votes_media_track`, `bx_podcasts_reactions`, `bx_podcasts_reactions_track`, `bx_podcasts_views_track`, `bx_podcasts_views_media_track`, `bx_podcasts_meta_keywords`, `bx_podcasts_meta_keywords_media`, `bx_podcasts_meta_keywords_media_camera`, `bx_podcasts_meta_locations`, `bx_podcasts_meta_mentions`, `bx_podcasts_reports`, `bx_podcasts_reports_track`, `bx_podcasts_reports_media`, `bx_podcasts_reports_media_track`, `bx_podcasts_favorites_track`, `bx_podcasts_favorites_lists`, `bx_podcasts_fav_media_track`, `bx_podcasts_scores`, `bx_podcasts_scores_track`, `bx_podcasts_scores_media`, `bx_podcasts_scores_media_track`;


-- STORAGES & TRANSCODERS
DELETE FROM `sys_objects_storage` WHERE `object` = 'bx_podcasts_files' OR `object` = 'bx_podcasts_photos_resized' OR `object` = 'bx_podcasts_sounds_resized';
DELETE FROM `sys_storage_tokens` WHERE `object` = 'bx_podcasts_files' OR `object` = 'bx_podcasts_photos_resized' OR `object` = 'bx_podcasts_sounds_resized';

DELETE FROM `sys_objects_transcoder` WHERE `object` IN('bx_podcasts_preview', 'bx_podcasts_browse', 'bx_podcasts_big', 'bx_podcasts_video_poster_browse', 'bx_podcasts_video_poster_preview', 'bx_podcasts_video_poster_big', 'bx_podcasts_video_mp4', 'bx_podcasts_video_mp4_hd', 'bx_podcasts_proxy_preview', 'bx_podcasts_proxy_browse', 'bx_podcasts_proxy_cover');
DELETE FROM `sys_transcoder_filters` WHERE `transcoder_object` IN('bx_podcasts_preview', 'bx_podcasts_browse', 'bx_podcasts_big', 'bx_podcasts_video_poster_browse', 'bx_podcasts_video_poster_preview', 'bx_podcasts_video_poster_big', 'bx_podcasts_video_mp4', 'bx_podcasts_video_mp4_hd');
DELETE FROM `sys_transcoder_images_files` WHERE `transcoder_object` IN('bx_podcasts_preview', 'bx_podcasts_browse', 'bx_podcasts_big', 'bx_podcasts_video_poster_browse', 'bx_podcasts_video_poster_preview', 'bx_podcasts_video_poster_big', 'bx_podcasts_video_mp4', 'bx_podcasts_video_mp4_hd');
DELETE FROM `sys_transcoder_videos_files` WHERE `transcoder_object` IN('bx_podcasts_video_mp4', 'bx_podcasts_video_mp4_hd');
DELETE FROM `sys_transcoder_audio_files` WHERE `transcoder_object` IN('bx_podcasts_sounds_mp3');
DELETE FROM `sys_objects_transcoder` WHERE `object` = 'bx_podcasts_sounds_mp3';
DELETE FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_podcasts_sounds_mp3';


-- FORMS
DELETE FROM `sys_objects_form` WHERE `module` = 'bx_podcasts';
DELETE FROM `sys_form_displays` WHERE `module` = 'bx_podcasts';
DELETE FROM `sys_form_inputs` WHERE `module` = 'bx_podcasts';
DELETE FROM `sys_form_display_inputs` WHERE `display_name` LIKE 'bx_podcasts%';


-- PRE-VALUES
DELETE FROM `sys_form_pre_lists` WHERE `module` = 'bx_podcasts';
DELETE FROM `sys_form_pre_values` WHERE `Key` IN('bx_podcasts_cats', 'bx_podcasts_types');


-- COMMENTS
DELETE FROM `sys_objects_cmts` WHERE `Name` LIKE 'bx_podcasts%';


-- VOTES
DELETE FROM `sys_objects_vote` WHERE `Name` LIKE 'bx_podcasts%';


-- SCORES
DELETE FROM `sys_objects_score` WHERE `name` LIKE 'bx_podcasts%';


-- REPORTS
DELETE FROM `sys_objects_report` WHERE `name` LIKE 'bx_podcasts%';


-- VIEWS
DELETE FROM `sys_objects_view` WHERE `name` LIKE 'bx_podcasts%';


-- FAFORITES
DELETE FROM `sys_objects_favorite` WHERE `name` LIKE 'bx_podcasts%';


-- FEATURED
DELETE FROM `sys_objects_feature` WHERE `name` LIKE 'bx_podcasts%';


-- CONTENT INFO
DELETE FROM `sys_objects_content_info` WHERE `name` IN ('bx_podcasts', 'bx_podcasts_media', 'bx_podcasts_cmts', 'bx_podcasts_media_cmts');

DELETE FROM `sys_content_info_grids` WHERE `object` IN ('bx_podcasts');


-- SEARCH EXTENDED
DELETE FROM `sys_objects_search_extended` WHERE `module` = 'bx_podcasts';


-- STUDIO: page & widget
DELETE FROM `tp`, `tw`, `twb`, `tpw` 
USING `sys_std_pages` AS `tp` LEFT JOIN `sys_std_widgets` AS `tw` ON `tp`.`id` = `tw`.`page_id` LEFT JOIN `sys_std_widgets_bookmarks` AS `twb` ON `tw`.`id` = `twb`.`widget_id` LEFT JOIN `sys_std_pages_widgets` AS `tpw` ON `tw`.`id` = `tpw`.`widget_id`
WHERE  `tp`.`name` = 'bx_podcasts';
