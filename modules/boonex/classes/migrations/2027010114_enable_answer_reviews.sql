-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT `object`, `cell_id`, 'bx_classes', '_bx_classes_page_block_title_answer_reviews', '_bx_classes_page_block_title_answer_reviews', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:10:"bx_classes";s:6:"method";s:14:"answer_reviews";s:6:"params";a:1:{i:0;s:12:"{profile_id}";}}', 0, 0, 1, 3 FROM `sys_pages_blocks`
WHERE `object` = 'bx_classes_context' AND `module` = 'bx_classes' AND `content` LIKE '%"classes_in_context"%'
    AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_classes_context' AND `module` = 'bx_classes'
        AND `content` LIKE '%"answer_reviews"%')
LIMIT 1;

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT `object`, `cell_id`, 'bx_classes', '_bx_classes_page_block_title_answer_reviews', '_bx_classes_page_block_title_answer_reviews', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:10:"bx_classes";s:6:"method";s:14:"answer_reviews";s:6:"params";a:1:{i:0;s:12:"{profile_id}";}}', 0, 0, 0, 0 FROM `sys_pages_blocks`
WHERE `object` = 'trigger_page_group_view_entry' AND `module` = 'bx_classes' AND `content` LIKE '%"classes_in_context"%'
    AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'trigger_page_group_view_entry' AND `module` = 'bx_classes'
        AND `content` LIKE '%"answer_reviews"%')
LIMIT 1;
