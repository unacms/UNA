-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
UPDATE `sys_pages_blocks` SET `active_api`=`active` WHERE `object`='sys_home' AND `module`='bx_reputation' AND `title_system`='_bx_reputation_page_block_title_leaderboard' AND `active`=1 AND `active_api`=0 AND `config_api`='';
UPDATE `sys_pages_blocks` SET `active_api`=`active` WHERE `object`='bx_reputation_info' AND `module`='bx_reputation' AND `title`='_bx_reputation_page_block_title_levels' AND `active`=1 AND `active_api`=0 AND `config_api`='';
