-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

SET @iVideoCategory = (SELECT `ID` FROM `sys_options_categories` WHERE `name` = 'bx_videos' LIMIT 1);

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_videos_bitrate_480', '768', @iVideoCategory, '_bx_videos_bitrate_480', 'digit', '', '', '', 40
WHERE @iVideoCategory IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_videos_bitrate_480');

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_videos_bitrate_720', '1500', @iVideoCategory, '_bx_videos_bitrate_720', 'digit', '', '', '', 41
WHERE @iVideoCategory IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_videos_bitrate_720');

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_videos_bitrate_1080', '3000', @iVideoCategory, '_bx_videos_bitrate_1080', 'digit', '', '', '', 42
WHERE @iVideoCategory IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_videos_bitrate_1080');
