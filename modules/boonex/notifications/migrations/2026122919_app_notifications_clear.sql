-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: app
UPDATE `sys_pages_blocks` b INNER JOIN `sys_pages_blocks` v ON v.`object` = b.`object` AND v.`module` = b.`module`
SET b.`active_api` = 1
WHERE b.`object` = 'bx_notifications_view' AND b.`module` = 'bx_notifications' AND b.`title` = '_bx_ntfs_clear_title'
AND v.`title` = '_bx_ntfs_page_block_title_view' AND v.`active_api` = 1 AND v.`cell_id` > 0 AND b.`active_api` = 0;
