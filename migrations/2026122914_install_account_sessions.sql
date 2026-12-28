-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_account_settings_pwd', p.`cell_id`, 'system', '', '_sys_account_sessions_title', p.`designbox_id`, 0, 0, p.`visible_for_levels`, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:16:"account_sessions";s:6:"params";a:0:{}s:5:"class";s:19:"TemplServiceAccount";}', 0, 1, 1, p.`order` + 1
FROM `sys_pages_blocks` p
WHERE p.`object` = 'sys_account_settings_pwd' AND p.`module` = 'system' AND p.`title` = '_sys_page_block_title_account_settings_pwd'
AND p.`active` = 1 AND p.`cell_id` > 0
AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_account_settings_pwd' AND `module` = 'system' AND `title` = '_sys_account_sessions_title')
ORDER BY p.`id` LIMIT 1;
