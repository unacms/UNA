-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Messenger: video calls through LiveKit (LiveKit Cloud or a server of the operator's own), set in the Video calls
-- settings beside Jitsi. A site that already has a Jitsi server keeps Jitsi; any other site gets LiveKit.
SET @iCategId = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_messenger_jitsi' LIMIT 1);
SET @sProvider = IF((SELECT TRIM(`value`) FROM `sys_options` WHERE `name` = 'bx_messenger_jitsi_server' LIMIT 1) <> '', 'jitsi', 'livekit');

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_messenger_calls_provider', @sProvider, @iCategId, '_bx_messenger_calls_provider', 'select', '', '', 'livekit,jitsi', 2 FROM DUAL
WHERE @iCategId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_messenger_calls_provider');

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_messenger_livekit_url', '', @iCategId, '_bx_messenger_livekit_url', 'digit', '', '', '', 3 FROM DUAL
WHERE @iCategId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_messenger_livekit_url');

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_messenger_livekit_api_key', '', @iCategId, '_bx_messenger_livekit_api_key', 'digit', '', '', '', 4 FROM DUAL
WHERE @iCategId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_messenger_livekit_api_key');

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_messenger_livekit_api_secret', '', @iCategId, '_bx_messenger_livekit_api_secret', 'digit', '', '', '', 5 FROM DUAL
WHERE @iCategId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_messenger_livekit_api_secret');

-- The Jitsi settings follow the LiveKit ones.
UPDATE `sys_options` SET `order` = 6 WHERE `name` = 'bx_messenger_jitsi_server' AND `order` = 2;
UPDATE `sys_options` SET `order` = 7 WHERE `name` = 'bx_messenger_jitsi_chat' AND `order` = 3;
UPDATE `sys_options` SET `order` = 8 WHERE `name` = 'bx_messenger_jitsi_sync' AND `order` = 4;
UPDATE `sys_options` SET `order` = 9 WHERE `name` = 'bx_messenger_jitsi_hide_info' AND `order` = 5;
UPDATE `sys_options` SET `order` = 10 WHERE `name` = 'bx_messenger_jitsi_enable_watermark' AND `order` = 6;
UPDATE `sys_options` SET `order` = 11 WHERE `name` = 'bx_messenger_jitsi_watermark_link' AND `order` = 7;
UPDATE `sys_options` SET `order` = 12 WHERE `name` = 'bx_messenger_jitsi_only_for_private' AND `order` = 8;
UPDATE `sys_options` SET `order` = 13 WHERE `name` = 'bx_messenger_jwt_app_id' AND `order` = 9;
UPDATE `sys_options` SET `order` = 14 WHERE `name` = 'bx_messenger_jwt_app_secret' AND `order` = 10;
UPDATE `sys_options` SET `order` = 15 WHERE `name` = 'bx_messenger_jitsi_support_url' AND `order` = 11;
