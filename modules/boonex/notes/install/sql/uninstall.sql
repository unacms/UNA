
-- TABLES
DROP TABLE IF EXISTS `bx_notes_notes`, `bx_notes_covers`, `bx_notes_files`, `bx_notes_photos`, `bx_notes_photos_resized`, `bx_notes_links`, `bx_notes_links2content`, `bx_notes_videos`, `bx_notes_videos_resized`, `bx_notes_sounds`, `bx_notes_sounds_resized`, `bx_notes_cmts`, `bx_notes_cmts_notes`, `bx_notes_votes`, `bx_notes_votes_track`, `bx_notes_reactions`, `bx_notes_reactions_track`, `bx_notes_views_track`, `bx_notes_meta_keywords`, `bx_notes_meta_locations`, `bx_notes_meta_mentions`, `bx_notes_reports`, `bx_notes_reports_track`, `bx_notes_favorites_track`, `bx_notes_favorites_lists`, `bx_notes_scores`, `bx_notes_scores_track`, `bx_notes_polls`, `bx_notes_polls_answers`, `bx_notes_polls_answers_votes`, `bx_notes_polls_answers_votes_track`;

-- STORAGES & TRANSCODERS
DELETE FROM `sys_objects_storage` WHERE `object` IN ('bx_notes_covers', 'bx_notes_files', 'bx_notes_photos', 'bx_notes_photos_resized', 'bx_notes_sounds', 'bx_notes_sounds_resized', 'bx_notes_videos', 'bx_notes_videos_resized');
DELETE FROM `sys_storage_tokens` WHERE `object` IN ('bx_notes_covers', 'bx_notes_files', 'bx_notes_photos', 'bx_notes_photos_resized', 'bx_notes_sounds', 'bx_notes_sounds_resized', 'bx_notes_videos', 'bx_notes_videos_resized');

DELETE FROM `sys_objects_transcoder` WHERE `object` IN ('bx_notes_cover', 'bx_notes_gallery', 'bx_notes_gallery_files', 'bx_notes_gallery_photos', 'bx_notes_miniature', 'bx_notes_miniature_photos', 'bx_notes_preview', 'bx_notes_preview_files', 'bx_notes_preview_photos', 'bx_notes_sounds_mp3', 'bx_notes_videos_mp4', 'bx_notes_videos_mp4_hd', 'bx_notes_videos_poster', 'bx_notes_videos_poster_preview', 'bx_notes_view_photos');
DELETE FROM `sys_transcoder_filters` WHERE `transcoder_object` IN ('bx_notes_cover', 'bx_notes_gallery', 'bx_notes_gallery_files', 'bx_notes_gallery_photos', 'bx_notes_miniature', 'bx_notes_miniature_photos', 'bx_notes_preview', 'bx_notes_preview_files', 'bx_notes_preview_photos', 'bx_notes_sounds_mp3', 'bx_notes_videos_mp4', 'bx_notes_videos_mp4_hd', 'bx_notes_videos_poster', 'bx_notes_videos_poster_preview', 'bx_notes_view_photos');
DELETE FROM `sys_transcoder_images_files` WHERE `transcoder_object` IN ('bx_notes_cover', 'bx_notes_gallery', 'bx_notes_gallery_files', 'bx_notes_gallery_photos', 'bx_notes_miniature', 'bx_notes_miniature_photos', 'bx_notes_preview', 'bx_notes_preview_files', 'bx_notes_preview_photos', 'bx_notes_sounds_mp3', 'bx_notes_videos_mp4', 'bx_notes_videos_mp4_hd', 'bx_notes_videos_poster', 'bx_notes_videos_poster_preview', 'bx_notes_view_photos');

-- FORMS
DELETE FROM `sys_form_display_inputs` WHERE `display_name` IN (SELECT `display_name` FROM `sys_form_displays` WHERE `module` = 'bx_notes');
DELETE FROM `sys_objects_form` WHERE `module` = 'bx_notes';
DELETE FROM `sys_form_displays` WHERE `module` = 'bx_notes';
DELETE FROM `sys_form_inputs` WHERE `module` = 'bx_notes';

-- PRE-VALUES
DELETE FROM `sys_form_pre_lists` WHERE `module` = 'bx_notes';

DELETE FROM `sys_form_pre_values` WHERE `Key` IN('bx_notes_cats');

-- CATEGORIES
DELETE FROM `sys_categories` WHERE `module` = 'bx_notes';
DELETE FROM `sys_categories2objects` WHERE `module` = 'bx_notes';

-- COMMENTS
DELETE FROM `sys_objects_cmts` WHERE `Module` = 'bx_notes';

-- VOTES
DELETE FROM `sys_objects_vote` WHERE `Name` IN ('bx_notes', 'bx_notes_reactions', 'bx_notes_poll_answers');

-- SCORES
DELETE FROM `sys_objects_score` WHERE `name` = 'bx_notes';

-- REPORTS
DELETE FROM `sys_objects_report` WHERE `name` = 'bx_notes';

-- VIEWS
DELETE FROM `sys_objects_view` WHERE `name` = 'bx_notes';

-- FAVORITES
DELETE FROM `sys_objects_favorite` WHERE `name` = 'bx_notes';

-- FEATURED
DELETE FROM `sys_objects_feature` WHERE `name` = 'bx_notes';

-- CONTENT INFO
DELETE FROM `sys_objects_content_info` WHERE `name` IN ('bx_notes', 'bx_notes_cmts');

DELETE FROM `sys_content_info_grids` WHERE `object` IN ('bx_notes');

-- SEARCH EXTENDED
DELETE FROM `sys_objects_search_extended` WHERE `module` = 'bx_notes';

-- STUDIO: page & widget
DELETE FROM `tp`, `tw`, `twb`, `tpw`
USING `sys_std_pages` AS `tp` LEFT JOIN `sys_std_widgets` AS `tw` ON `tp`.`id` = `tw`.`page_id` LEFT JOIN `sys_std_widgets_bookmarks` AS `twb` ON `tw`.`id` = `twb`.`widget_id` LEFT JOIN `sys_std_pages_widgets` AS `tpw` ON `tw`.`id` = `tpw`.`widget_id`
WHERE  `tp`.`name` = 'bx_notes';
