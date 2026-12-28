-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
UPDATE `sys_pages_blocks` SET `config_api`='{"stack_on_mobile":true}'
WHERE `module`='bx_reputation' AND `cell_id`=2 AND `config_api`=''
  AND ((`object`='bx_reputation_history' AND `title`='_bx_reputation_page_block_title_summary')
    OR (`object`='bx_reputation_info' AND `title`='_bx_reputation_page_block_title_levels'));
