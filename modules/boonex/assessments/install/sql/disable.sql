SET @sAssessments = 'bx_assessments';
DELETE FROM `sys_pages_blocks` WHERE `module` = @sAssessments;
DELETE FROM `sys_objects_page` WHERE `module` = @sAssessments;
DELETE FROM `sys_menu_items` WHERE `module` = @sAssessments;
DELETE m FROM `sys_acl_matrix` m JOIN `sys_acl_actions` a ON m.`IDAction` = a.`ID` WHERE a.`Module` = @sAssessments;
DELETE FROM `sys_acl_actions` WHERE `Module` = @sAssessments;
DELETE a FROM `sys_alerts` a JOIN `sys_alerts_handlers` h ON a.`handler_id` = h.`id` WHERE h.`name` = @sAssessments;
DELETE FROM `sys_alerts_handlers` WHERE `name` = @sAssessments;
