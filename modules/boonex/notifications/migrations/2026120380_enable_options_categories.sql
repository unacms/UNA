-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Notifications: the module's settings in Studio in sections (on the site, what members are notified about,
-- email and push digests, the email and push queue, text length) instead of one list. Options keep their values.
SET @iTypeId = (SELECT `id` FROM `sys_options_types` WHERE `name` = 'bx_notifications' LIMIT 1);
SET @iCategSite = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_notifications' LIMIT 1);

UPDATE `sys_options_categories` SET `caption` = '_bx_ntfs_options_category_site' WHERE `name` = 'bx_notifications' AND `caption` = '_bx_ntfs';

INSERT IGNORE INTO `sys_options_categories` (`type_id`, `name`, `caption`, `hidden`, `order`) VALUES
(@iTypeId, 'bx_notifications_events', '_bx_ntfs_options_category_events', 0, 2),
(@iTypeId, 'bx_notifications_digest', '_bx_ntfs_options_category_digest', 0, 3),
(@iTypeId, 'bx_notifications_queue', '_bx_ntfs_options_category_queue', 0, 4),
(@iTypeId, 'bx_notifications_text', '_bx_ntfs_options_category_text', 0, 5);

SET @iCategEvents = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_notifications_events' LIMIT 1);
SET @iCategDigest = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_notifications_digest' LIMIT 1);
SET @iCategQueue = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_notifications_queue' LIMIT 1);
SET @iCategText = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_notifications_text' LIMIT 1);

UPDATE `sys_options` SET `category_id` = @iCategEvents WHERE `category_id` = @iCategSite AND `name` IN ('bx_notifications_enable_own_actions', 'bx_notifications_enable_comment_post_ext', 'bx_notifications_enable_reply_as_comment', 'bx_notifications_enable_group_events', 'bx_notifications_enable_group_events_db', 'bx_notifications_enable_group_settings');
UPDATE `sys_options` SET `category_id` = @iCategDigest WHERE `category_id` = @iCategSite AND `name` IN ('bx_notifications_digest_frequency', 'bx_notifications_digest_hour', 'bx_notifications_digest_window', 'bx_notifications_digest_skip_seen', 'bx_notifications_digest_max_objects');
UPDATE `sys_options` SET `category_id` = @iCategQueue WHERE `category_id` = @iCategSite AND `name` IN ('bx_notifications_delivery_timeout', 'bx_notifications_queue_add_threshold', 'bx_notifications_queue_add_limit');
UPDATE `sys_options` SET `category_id` = @iCategText WHERE `category_id` = @iCategSite AND `name` IN ('bx_notifications_summary_chars', 'bx_notifications_owner_name_chars', 'bx_notifications_content_chars', 'bx_notifications_email_subject_chars', 'bx_notifications_push_message_chars');

-- grouping after the rest of its section, the daily hour next to the frequency
UPDATE `sys_options` SET `order` = 50 WHERE `name` = 'bx_notifications_enable_group_events' AND `order` = 11;
UPDATE `sys_options` SET `order` = 51 WHERE `name` = 'bx_notifications_enable_group_events_db' AND `order` = 13;
UPDATE `sys_options` SET `order` = 52 WHERE `name` = 'bx_notifications_enable_group_settings' AND `order` = 10;
UPDATE `sys_options` SET `order` = 61 WHERE `name` = 'bx_notifications_digest_hour' AND `order` = 62;
UPDATE `sys_options` SET `order` = 62 WHERE `name` = 'bx_notifications_digest_window' AND `order` = 61;

-- push notifications have their own default frequency, in the digests section
INSERT IGNORE INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `info`, `type`, `check`, `check_params`, `check_error`, `extra`, `order`) VALUES
('bx_notifications_digest_push_frequency', 'instant', @iCategDigest, '_bx_ntfs_option_digest_push_frequency', '_bx_ntfs_option_digest_push_frequency_inf', 'select', '', '', '', 'a:2:{s:6:"module";s:16:"bx_notifications";s:6:"method";s:22:"get_digest_frequencies";}', 65);
