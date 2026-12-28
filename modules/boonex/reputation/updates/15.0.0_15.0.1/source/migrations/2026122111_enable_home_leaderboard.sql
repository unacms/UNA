-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `visible_for_levels`, `hidden_on`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_home', 4, 'bx_reputation', '_bx_reputation_page_block_title_leaderboard', '_bx_reputation_page_block_title_leaderboard', 13, 0, s.`visible_for_levels`, s.`hidden_on`, 'service', 'a:2:{s:6:"module";s:13:"bx_reputation";s:6:"method";s:16:"get_home_leaders";}', 0, 0, 1, -1
FROM `sys_pages_blocks` s
WHERE s.`object`='sys_home' AND s.`module`='bx_reputation' AND s.`title_system`='_bx_reputation_page_block_title_system_summary'
  AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object`='sys_home' AND `module`='bx_reputation' AND `title_system`='_bx_reputation_page_block_title_leaderboard')
LIMIT 1;
