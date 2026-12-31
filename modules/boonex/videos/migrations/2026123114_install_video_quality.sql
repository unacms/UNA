-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

UPDATE `sys_transcoder_filters` SET `filter_params` = 'a:4:{s:1:"h";s:3:"480";s:13:"video_bitrate";s:3:"768";s:20:"video_bitrate_option";s:21:"bx_videos_bitrate_480";s:10:"force_type";s:3:"mp4";}'
WHERE `transcoder_object` = 'bx_videos_video_mp4' AND `filter` = 'Mp4' AND `order` = 0
AND BINARY `filter_params` = 'a:2:{s:1:"h";s:3:"480";s:10:"force_type";s:3:"mp4";}';

UPDATE `sys_transcoder_filters` SET `filter_params` = 'a:4:{s:1:"h";s:3:"720";s:13:"video_bitrate";s:4:"1500";s:20:"video_bitrate_option";s:21:"bx_videos_bitrate_720";s:10:"force_type";s:3:"mp4";}'
WHERE `transcoder_object` = 'bx_videos_video_mp4_hd' AND `filter` = 'Mp4' AND `order` = 0
AND BINARY `filter_params` = 'a:3:{s:1:"h";s:3:"720";s:13:"video_bitrate";s:4:"1536";s:10:"force_type";s:3:"mp4";}';

INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`)
SELECT 'bx_videos_video_mp4_fhd', 'bx_videos_media_resized', 'Storage', 'a:1:{s:6:"object";s:16:"bx_videos_videos";}', 'no', 0, 0, 0, 'BxDolTranscoderVideo', ''
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = 'bx_videos_video_mp4_fhd');

-- Capture the last pre-upgrade upload once. Replaying the migration must keep the boundary.
SET @iVideoLastId = (SELECT COALESCE(MAX(`id`), 0) FROM `bx_videos_videos`);
INSERT INTO `sys_transcoder_filters` (`transcoder_object`, `filter`, `filter_params`, `order`)
SELECT 'bx_videos_video_mp4_fhd', 'Mp4', CONCAT('a:5:{s:1:"h";s:4:"1080";s:13:"video_bitrate";s:4:"3000";s:20:"video_bitrate_option";s:22:"bx_videos_bitrate_1080";s:10:"force_type";s:3:"mp4";s:8:"after_id";i:', @iVideoLastId, ';}'), 0
WHERE NOT EXISTS (SELECT 1 FROM `sys_transcoder_filters` WHERE `transcoder_object` = 'bx_videos_video_mp4_fhd');
