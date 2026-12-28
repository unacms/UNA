-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

UPDATE `sys_pages_blocks` SET `active_api` = 1
WHERE `module` = 'bx_reminders' AND `object` = 'sys_dashboard'
AND `title_system` = '_bx_reminders_page_block_title_sys_view'
AND `title` = '_bx_reminders_page_block_title_view' AND `type` = 'service'
AND `content` = 'a:2:{s:6:"module";s:12:"bx_reminders";s:6:"method";s:14:"get_block_view";}'
AND `active` = 1 AND `active_api` = 0 AND `config_api` = '' AND `hidden_on` = '' AND `copyable` = 1 AND `deletable` = 0;
