-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
UPDATE `sys_pages_blocks` SET `designbox_id`=11
WHERE `object`='bx_reputation_leaderboard' AND `module`='bx_reputation' AND `cell_id`=1
  AND `title`='_bx_reputation_page_block_title_leaderboard' AND `designbox_id`=13
  AND `content`='a:3:{s:6:"module";s:13:"bx_reputation";s:6:"method";s:21:"get_block_leaderboard";s:6:"params";a:4:{i:0;i:0;i:1;i:0;i:2;b:1;i:3;b:1;}}';
