-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: app

UPDATE `sys_pages_blocks` SET `active_api` = 1
WHERE `module` = 'bx_feedback' AND `object` IN ('sys_home', 'sys_dashboard')
AND `title` = '_bx_feedback_page_block_title_question' AND `type` = 'service'
AND `content` = 'a:2:{s:6:"module";s:11:"bx_feedback";s:6:"method";s:18:"get_block_question";}'
AND `active` = 1 AND `active_api` = 0 AND `config_api` = '' AND `hidden_on` = ''
AND `deletable` = 0 AND `copyable` = (`object` = 'sys_home');
