-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: app
UPDATE `sys_pages_blocks` b INNER JOIN `sys_pages_blocks` p ON p.`object` = b.`object` AND p.`module` = b.`module`
SET b.`active_api` = 1
WHERE b.`object` = 'sys_account_settings_pwd' AND b.`module` = 'system' AND b.`title` = '_sys_account_sessions_title'
AND p.`title` = '_sys_page_block_title_account_settings_pwd' AND p.`active_api` = 1 AND p.`cell_id` > 0 AND b.`active_api` = 0;
