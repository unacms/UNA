-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_objects_uploader` (`object`, `active`, `override_class_name`, `override_class_file`)
SELECT 'bx_events_photos_html5', 1, 'BxEventsUploaderPhotos', 'modules/boonex/events/classes/BxEventsUploaderPhotos.php' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_uploader` WHERE `object` = 'bx_events_photos_html5');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `hidden_on`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_events_view_profile', 2, 'bx_events', '', '_bx_events_form_profile_input_photos', 11, '', 2147483647, 'service', 'a:2:{s:6:\"module\";s:9:\"bx_events\";s:6:\"method\";s:18:\"entity_attachments\";}', 0, 0, 1, 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_events_view_profile' AND `module` = 'bx_events' AND `title` = '_bx_events_form_profile_input_photos');
