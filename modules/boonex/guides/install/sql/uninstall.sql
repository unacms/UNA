DROP TABLE IF EXISTS `bx_guides_progress`;
-- TABLES
DROP TABLE IF EXISTS `bx_guides_guides`, `bx_guides_covers`, `bx_guides_files`, `bx_guides_photos`, `bx_guides_photos_resized`, `bx_guides_links`, `bx_guides_links2content`, `bx_guides_videos`, `bx_guides_videos_resized`, `bx_guides_sounds`, `bx_guides_sounds_resized`, `bx_guides_cmts`, `bx_guides_cmts_notes`, `bx_guides_votes`, `bx_guides_votes_track`, `bx_guides_reactions`, `bx_guides_reactions_track`, `bx_guides_views_track`, `bx_guides_meta_keywords`, `bx_guides_meta_locations`, `bx_guides_meta_mentions`, `bx_guides_reports`, `bx_guides_reports_track`, `bx_guides_favorites_track`, `bx_guides_favorites_lists`, `bx_guides_scores`, `bx_guides_scores_track`, `bx_guides_polls`, `bx_guides_polls_answers`, `bx_guides_polls_answers_votes`, `bx_guides_polls_answers_votes_track`;

-- STORAGES & TRANSCODERS
DELETE FROM `sys_objects_storage` WHERE `object` LIKE 'bx_guides_%';
DELETE FROM `sys_storage_tokens` WHERE `object` LIKE 'bx_guides_%';

DELETE FROM `sys_objects_transcoder` WHERE `object` LIKE 'bx_guides_%';
DELETE FROM `sys_transcoder_filters` WHERE `transcoder_object` LIKE 'bx_guides_%';
DELETE FROM `sys_transcoder_images_files` WHERE `transcoder_object` LIKE 'bx_guides_%';

-- FORMS
DELETE FROM `sys_objects_form` WHERE `module` = 'bx_guides';
DELETE FROM `sys_form_displays` WHERE `module` = 'bx_guides';
DELETE FROM `sys_form_inputs` WHERE `module` = 'bx_guides';
DELETE FROM `sys_form_display_inputs` WHERE `display_name` LIKE 'bx_guides_%';

-- PRE-VALUES
DELETE FROM `sys_form_pre_lists` WHERE `module` = 'bx_guides';

DELETE FROM `sys_form_pre_values` WHERE `Key` IN('bx_guides_cats');

-- CATEGORIES
DELETE FROM `sys_categories` WHERE `module` = 'bx_guides';
DELETE FROM `sys_categories2objects` WHERE `module` = 'bx_guides';

-- COMMENTS
DELETE FROM `sys_objects_cmts` WHERE `Name` LIKE 'bx_guides%';

-- VOTES
DELETE FROM `sys_objects_vote` WHERE `Name` IN ('bx_guides', 'bx_guides_reactions', 'bx_guides_poll_answers');

-- SCORES
DELETE FROM `sys_objects_score` WHERE `name` = 'bx_guides';

-- REPORTS
DELETE FROM `sys_objects_report` WHERE `name` = 'bx_guides';

-- VIEWS
DELETE FROM `sys_objects_view` WHERE `name` = 'bx_guides';

-- FAFORITES
DELETE FROM `sys_objects_favorite` WHERE `name` = 'bx_guides';

-- FEATURED
DELETE FROM `sys_objects_feature` WHERE `name` = 'bx_guides';

-- CONTENT INFO
DELETE FROM `sys_objects_content_info` WHERE `name` IN ('bx_guides', 'bx_guides_cmts');

DELETE FROM `sys_content_info_grids` WHERE `object` IN ('bx_guides');

-- SEARCH EXTENDED
DELETE FROM `sys_objects_search_extended` WHERE `module` = 'bx_guides';

-- STUDIO: page & widget
DELETE FROM `tp`, `tw`, `twb`, `tpw`
USING `sys_std_pages` AS `tp` LEFT JOIN `sys_std_widgets` AS `tw` ON `tp`.`id` = `tw`.`page_id` LEFT JOIN `sys_std_widgets_bookmarks` AS `twb` ON `tw`.`id` = `twb`.`widget_id` LEFT JOIN `sys_std_pages_widgets` AS `tpw` ON `tw`.`id` = `tpw`.`widget_id`
WHERE  `tp`.`name` = 'bx_guides';
