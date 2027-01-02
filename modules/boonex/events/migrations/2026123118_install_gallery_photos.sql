-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

CREATE TABLE IF NOT EXISTS `bx_events_photos` (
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
  `gallery_id` int(10) unsigned NOT NULL DEFAULT 0,
  KEY `gallery` (`gallery_id`),
  PRIMARY KEY (`id`),
  UNIQUE KEY `remote_id` (`remote_id`)
);

INSERT INTO `sys_objects_storage` (`object`, `engine`, `params`, `token_life`, `cache_control`, `levels`, `table_files`, `ext_mode`, `ext_allow`, `ext_deny`, `quota_size`, `current_size`, `quota_number`, `current_number`, `max_file_size`, `ts`)
SELECT 'bx_events_photos', src.`engine`, '', 360, 2592000, 3, 'bx_events_photos', 'allow-deny', '{image}', '', 0, 0, 0, 0, 0, 0 FROM (SELECT `engine` FROM `sys_objects_storage` WHERE `object` = 'bx_events_pics') src
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_storage` WHERE `object` = 'bx_events_photos');

INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`)
SELECT 'bx_events_photo_preview', 'bx_events_pics_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_events_photos";}', 'yes', '1', '2592000', '0' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_events_photo_preview');

INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`)
SELECT 'bx_events_photo_preview', 'Resize', 'a:2:{s:1:"w";s:3:"640";s:1:"h";s:3:"640";}', '0' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_events_photo_preview');

INSERT INTO `sys_form_inputs`(`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`)
SELECT 'bx_event', 'bx_events', 'pictures', 'a:1:{i:0;s:22:"bx_events_photos_html5";}', 'a:1:{s:22:"bx_events_photos_html5";s:25:"_sys_uploader_html5_title";}', 0, 'files', '_bx_events_form_profile_input_photos', '_bx_events_form_profile_input_photos', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_event' AND `name` = 'pictures');

-- Insert before the form controls without changing the order of existing fields.
UPDATE `sys_form_display_inputs` f
JOIN `sys_form_display_inputs` c ON c.`display_name` = f.`display_name` AND c.`input_name` = 'do_submit'
LEFT JOIN `sys_form_display_inputs` p ON p.`display_name` = f.`display_name` AND p.`input_name` = 'pictures'
SET f.`order` = f.`order` + 1
WHERE f.`display_name` = 'bx_event_add' AND p.`input_name` IS NULL AND f.`order` >= c.`order`;

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'bx_event_add', 'pictures', 2147483647, 1,
    COALESCE(MIN(IF(`input_name` = 'do_submit', `order` - 1, NULL)), MAX(`order`) + 1)
FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_event_add'
HAVING COUNT(*) > 0 AND SUM(`input_name` = 'pictures') = 0;

-- Insert before the form controls without changing the order of existing fields.
UPDATE `sys_form_display_inputs` f
JOIN `sys_form_display_inputs` c ON c.`display_name` = f.`display_name` AND c.`input_name` = 'controls'
LEFT JOIN `sys_form_display_inputs` p ON p.`display_name` = f.`display_name` AND p.`input_name` = 'pictures'
SET f.`order` = f.`order` + 1
WHERE f.`display_name` = 'bx_event_edit' AND p.`input_name` IS NULL AND f.`order` >= c.`order`;

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'bx_event_edit', 'pictures', 2147483647, 1,
    COALESCE(MIN(IF(`input_name` = 'controls', `order` - 1, NULL)), MAX(`order`) + 1)
FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_event_edit'
HAVING COUNT(*) > 0 AND SUM(`input_name` = 'pictures') = 0;
