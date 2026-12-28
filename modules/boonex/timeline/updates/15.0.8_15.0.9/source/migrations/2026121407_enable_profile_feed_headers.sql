-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- The folded SQL updated the triggers. Existing web profile pages already have copies.
UPDATE `sys_pages_blocks`
SET `designbox_id` = 14
WHERE `module` = 'bx_timeline'
  AND `object` LIKE '%!_view!_profile' ESCAPE '!'
  AND `title_system` = '_bx_timeline_page_block_title_system_view_profile'
  AND `title` = '_bx_timeline_page_block_title_view_profile'
  AND `type` = 'service'
  AND `content` = 'a:3:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:22:"get_block_view_profile";s:6:"params";a:1:{i:0;s:6:"{type}";}}'
  AND `active` = 1 AND `designbox_id` = 0;
