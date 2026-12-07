-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Switch bx_videos_home primary browse_public block to canvas-direct (designbox_id = 0) and 2-column gallery Content Card view,
-- and align video card footer metadata to author + date (retiring 5-star ratings on browse cards).

UPDATE `sys_pages_blocks`
SET `designbox_id` = 0
WHERE `object` = 'bx_videos_home'
  AND `module` = 'bx_videos'
  AND `content` LIKE '%browse_public%'
  AND `designbox_id` = 11;

UPDATE `sys_pages_blocks`
SET `content` = REPLACE(`content`, 's:8:"extended"', 's:7:"gallery"')
WHERE `object` = 'bx_videos_home'
  AND `module` = 'bx_videos'
  AND `content` LIKE '%browse_public%'
  AND `content` LIKE '%s:8:"extended"%';

UPDATE `sys_menu_items`
SET `order` = 1
WHERE `set_name` = 'bx_videos_snippet_meta'
  AND `module` = 'bx_videos'
  AND `name` = 'author'
  AND `order` = 3;

UPDATE `sys_menu_items`
SET `order` = 2
WHERE `set_name` = 'bx_videos_snippet_meta'
  AND `module` = 'bx_videos'
  AND `name` = 'date'
  AND `order` = 1;

UPDATE `sys_menu_items`
SET `active` = 0, `order` = 3
WHERE `set_name` = 'bx_videos_snippet_meta'
  AND `module` = 'bx_videos'
  AND `name` = 'rating'
  AND `active` = 1
  AND `order` = 2;
