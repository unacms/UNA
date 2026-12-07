-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Switch bx_posts_home primary browse_public block to canvas-direct (designbox_id = 0) and 2-column gallery Content Card view.

UPDATE `sys_pages_blocks`
SET `designbox_id` = 0
WHERE `object` = 'bx_posts_home'
  AND `module` = 'bx_posts'
  AND `content` LIKE '%browse_public%'
  AND `designbox_id` = 11;

UPDATE `sys_pages_blocks`
SET `content` = REPLACE(`content`, 's:8:"extended"', 's:7:"gallery"')
WHERE `object` = 'bx_posts_home'
  AND `module` = 'bx_posts'
  AND `content` LIKE '%browse_public%'
  AND `content` LIKE '%s:8:"extended"%';
