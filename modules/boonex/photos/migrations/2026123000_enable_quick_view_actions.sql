-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

-- Only extend the stock two-column quick view. Keep the full page's audience and device restrictions.
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `hidden_on`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT p.`object`, 2, a.`module`, a.`title`, a.`title`, a.`designbox_id`, a.`visible_for_levels`, a.`hidden_on`, a.`type`, a.`content`, 0, 0, a.`active`, 3
FROM `sys_objects_page` p
JOIN `sys_pages_blocks` a ON a.`object`='bx_photos_view_entry' AND a.`module`='bx_photos'
WHERE p.`object`='bx_photos_view_entry_brief' AND p.`layout_id`=2
  AND a.`title_system`='' AND a.`title`='_bx_photos_page_block_title_entry_all_actions'
  AND a.`type`='service' AND a.`content`='a:2:{s:6:"module";s:9:"bx_photos";s:6:"method";s:18:"entity_all_actions";}'
  AND (SELECT COUNT(*) FROM `sys_pages_blocks` b WHERE b.`object`=p.`object`)=3
  AND (SELECT COUNT(DISTINCT b.`title`) FROM `sys_pages_blocks` b
       WHERE b.`object`=p.`object` AND b.`module`='bx_photos' AND b.`active`=1 AND b.`title_system`=''
       AND ((b.`cell_id`=1 AND b.`order`=1 AND b.`title`='_bx_photos_page_block_title_entry_photo')
         OR (b.`cell_id`=2 AND b.`order`=1 AND b.`title`='_bx_photos_page_block_title_entry_info')
         OR (b.`cell_id`=2 AND b.`order`=2 AND b.`title`='_bx_photos_page_block_title_entry_author')))=3
ORDER BY a.`id` LIMIT 1;
