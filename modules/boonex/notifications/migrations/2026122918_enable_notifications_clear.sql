-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`)
SELECT p.`object`, p.`cell_id`, p.`module`, '_bx_ntfs_clear_title', p.`designbox_id`, p.`visible_for_levels`, 'service', 'a:2:{s:6:"module";s:16:"bx_notifications";s:6:"method";s:19:"clear_notifications";}', 0, 1, p.`order` + 1
FROM `sys_pages_blocks` p
WHERE p.`object` = 'bx_notifications_view' AND p.`module` = 'bx_notifications' AND p.`title` = '_bx_ntfs_page_block_title_view'
AND p.`active` = 1 AND p.`cell_id` > 0
AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_notifications_view' AND `module` = 'bx_notifications' AND `title` = '_bx_ntfs_clear_title')
ORDER BY p.`id` LIMIT 1;
