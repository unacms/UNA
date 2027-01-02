-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_convos_view_entry', 4, 'bx_convos', '_bx_cnv_shared_title', 13, 2147483647, 'service', 'a:2:{s:6:"module";s:9:"bx_convos";s:6:"method";s:19:"entity_shared_draft";}', 0, 0, 1, 3
FROM DUAL
WHERE EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object` = 'bx_convos_view_entry')
AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_convos_view_entry'
  AND `module` = 'bx_convos' AND (`title` = '_bx_cnv_shared_title' OR `content` LIKE '%entity_shared_draft%'));
