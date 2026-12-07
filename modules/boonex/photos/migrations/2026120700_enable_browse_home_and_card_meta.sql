-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Switch bx_photos_home primary browse_public block to canvas-direct (designbox_id = 0)
-- and align photo card footer metadata to author + date (retiring 5-star ratings and comment count on browse cards).

UPDATE `sys_pages_blocks`
SET `designbox_id` = 0
WHERE `object` = 'bx_photos_home'
  AND `module` = 'bx_photos'
  AND `content` LIKE '%browse_public%'
  AND `designbox_id` = 11;

UPDATE `sys_menu_items`
SET `active` = 1, `order` = 1
WHERE `set_name` = 'bx_photos_snippet_meta'
  AND `module` = 'bx_photos'
  AND `name` = 'author'
  AND `active` = 0
  AND `order` = 3;

UPDATE `sys_menu_items`
SET `active` = 1, `order` = 2
WHERE `set_name` = 'bx_photos_snippet_meta'
  AND `module` = 'bx_photos'
  AND `name` = 'date'
  AND `active` = 0
  AND `order` = 1;

UPDATE `sys_menu_items`
SET `active` = 0, `order` = 3
WHERE `set_name` = 'bx_photos_snippet_meta'
  AND `module` = 'bx_photos'
  AND `name` = 'rating'
  AND `active` = 1
  AND `order` = 2;

UPDATE `sys_menu_items`
SET `active` = 0
WHERE `set_name` = 'bx_photos_snippet_meta'
  AND `module` = 'bx_photos'
  AND `name` = 'comments'
  AND `active` = 1;
