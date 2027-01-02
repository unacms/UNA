SET @sThreads = 'bx_threads';
DELETE FROM `sys_pages_blocks` WHERE `module` = @sThreads;
DELETE FROM `sys_objects_page` WHERE `module` = @sThreads;
DELETE FROM `sys_menu_items` WHERE `module` = @sThreads;
DELETE m FROM `sys_acl_matrix` m JOIN `sys_acl_actions` a ON m.`IDAction` = a.`ID` WHERE a.`Module` = @sThreads;
DELETE FROM `sys_acl_actions` WHERE `Module` = @sThreads;
DELETE a FROM `sys_alerts` a JOIN `sys_alerts_handlers` h ON a.`handler_id` = h.`id` WHERE h.`name` = @sThreads;
DELETE FROM `sys_alerts_handlers` WHERE `name` = @sThreads;
