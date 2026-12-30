-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: app

UPDATE `sys_pages_blocks` b
JOIN `sys_pages_blocks` a ON a.`object`='bx_photos_view_entry' AND a.`module`=b.`module`
    AND a.`title_system`='' AND a.`title`=b.`title` AND a.`content`=b.`content`
SET b.`active_api`=1
WHERE b.`object`='bx_photos_view_entry_brief' AND b.`module`='bx_photos'
  AND b.`title_system`='_bx_photos_page_block_title_entry_all_actions' AND b.`title`=b.`title_system`
  AND b.`type`='service' AND b.`cell_id`=2 AND b.`order`=3 AND COALESCE(b.`config_api`, '')=''
  AND a.`active_api`=1 AND b.`active_api`=0;
