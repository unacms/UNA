-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Align API video card footer metadata to author + date (retiring rating and views from browse card snippet meta).

UPDATE `sys_menu_items`
SET `active_api` = 1
WHERE `set_name` = 'bx_videos_snippet_meta'
  AND `module` = 'bx_videos'
  AND `name` IN ('author', 'date')
  AND `active_api` = 0;

UPDATE `sys_menu_items`
SET `active_api` = 0
WHERE `set_name` = 'bx_videos_snippet_meta'
  AND `module` = 'bx_videos'
  AND `name` IN ('rating', 'views')
  AND `active_api` = 1;
