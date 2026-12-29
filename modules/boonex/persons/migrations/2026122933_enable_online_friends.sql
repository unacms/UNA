-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT '', 0, 'bx_persons', '_bx_persons_page_block_title_online_friends', '_bx_persons_page_block_title_online_friends', 11, 2147483646, 'service', 'a:2:{s:6:"module";s:10:"bx_persons";s:6:"method";s:21:"browse_online_friends";}', 0, 1, 1, COALESCE((SELECT MAX(`order`) FROM `sys_pages_blocks` WHERE `object` = '' AND `cell_id` = 0), 0) + 1
WHERE NOT EXISTS (
    SELECT 1 FROM `sys_pages_blocks`
    WHERE `object` = '' AND `cell_id` = 0 AND `module` = 'bx_persons' AND `title_system` = '_bx_persons_page_block_title_online_friends'
);
