-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_classes_view_entry', 2, 'bx_classes', '', '_bx_classes_page_block_title_meeting', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:10:"bx_classes";s:6:"method";s:13:"class_meeting";}', 0, 0, 1, 10
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_classes_view_entry'
        AND `module` = 'bx_classes' AND `content` = 'a:2:{s:6:"module";s:10:"bx_classes";s:6:"method";s:13:"class_meeting";}'
);
