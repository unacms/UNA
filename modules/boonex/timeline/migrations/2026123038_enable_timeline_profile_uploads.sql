-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

SET @iBlockOrder = (SELECT COALESCE(MAX(`order`), 0) FROM `sys_pages_blocks` WHERE `object` = '' AND `cell_id` = 0);

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT '', 0, 'bx_timeline', '_bx_timeline_page_block_title_system_profile_photos', '_bx_timeline_page_block_title_view_media_images', 11, 0, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:24:"get_block_profile_photos";s:6:"params";a:1:{i:0;s:6:"{type}";}}', 0, 1, 1, @iBlockOrder + 1
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_pages_blocks` WHERE `object` = '' AND `module` = 'bx_timeline' AND `title_system` = '_bx_timeline_page_block_title_system_profile_photos'
);

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT '', 0, 'bx_timeline', '_bx_timeline_page_block_title_system_profile_videos', '_bx_timeline_page_block_title_view_media_videos', 11, 0, 2147483647, 'service', 'a:3:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:24:"get_block_profile_videos";s:6:"params";a:1:{i:0;s:6:"{type}";}}', 0, 1, 1, @iBlockOrder + 2
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_pages_blocks` WHERE `object` = '' AND `module` = 'bx_timeline' AND `title_system` = '_bx_timeline_page_block_title_system_profile_videos'
);
