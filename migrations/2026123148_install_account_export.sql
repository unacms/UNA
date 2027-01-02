-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

SET @sExportService = 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:23:"account_settings_export";s:6:"params";a:0:{}s:5:"class";s:19:"TemplServiceAccount";}';
SET @iExportOrder = (SELECT COALESCE(MAX(`order`), 0) + 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_account_settings_info' AND `cell_id` = 1);
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_account_settings_info', 1, 'system', '', '_sys_account_export_title', 11, 0, 0, 2147483646, 'service', @sExportService, 0, 0, 1, @iExportOrder FROM DUAL
WHERE EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object` = 'sys_account_settings_info')
AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_account_settings_info' AND `module` = 'system' AND (`title` = '_sys_account_export_title' OR `content` = @sExportService));
