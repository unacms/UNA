-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
UPDATE `sys_pages_blocks`
SET `designbox_id`=11, `title_size`='compact', `icon`='trophy'
WHERE `object`='sys_home' AND `module`='bx_reputation'
  AND `title_system`='_bx_reputation_page_block_title_leaderboard'
  AND `designbox_id`=13 AND `title_size`='' AND `icon`='';
