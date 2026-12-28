-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

UPDATE `sys_pages_blocks` SET `active_api`=1
WHERE `module`='bx_tasks' AND `object`='bx_tasks_context_settings' AND `title`='_bx_tasks_page_block_title_context_authorize'
    AND `active`=1 AND `active_api`=0 AND `content`='a:3:{s:6:"module";s:8:"bx_tasks";s:6:"method";s:27:"get_block_context_authorize";s:6:"params";a:1:{i:0;s:12:"{profile_id}";}}';
