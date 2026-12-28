-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Match the old Home defaults only. Leave moved blocks and custom app configurations alone.
UPDATE `sys_pages_blocks` SET `active_api`=`active` WHERE `object`='sys_home' AND `module`='bx_reputation' AND `title_system`='_bx_reputation_page_block_title_system_summary'
  AND `cell_id`=2 AND `active`=1 AND `active_api`=0
  AND `visible_for_levels`=2147483644 AND `config_api`='';
