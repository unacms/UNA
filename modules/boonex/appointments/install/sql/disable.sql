SET @sAppointments = 'bx_appointments';
DELETE FROM `sys_pages_blocks` WHERE `module` = @sAppointments;
DELETE FROM `sys_objects_page` WHERE `module` = @sAppointments;
DELETE FROM `sys_menu_items` WHERE `module` = @sAppointments;
DELETE m FROM `sys_acl_matrix` m JOIN `sys_acl_actions` a ON m.`IDAction` = a.`ID` WHERE a.`Module` = @sAppointments;
DELETE FROM `sys_acl_actions` WHERE `Module` = @sAppointments;
DELETE a FROM `sys_alerts` a JOIN `sys_alerts_handlers` h ON a.`handler_id` = h.`id` WHERE h.`name` = @sAppointments;
DELETE FROM `sys_alerts_handlers` WHERE `name` = @sAppointments;
