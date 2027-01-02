SET @sTraveler = 'bx_traveler';
DELETE FROM `sys_pages_blocks` WHERE `module` = @sTraveler;
DELETE FROM `sys_objects_page` WHERE `module` = @sTraveler;
DELETE FROM `sys_menu_items` WHERE `module` = @sTraveler;
DELETE m FROM `sys_acl_matrix` m JOIN `sys_acl_actions` a ON m.`IDAction` = a.`ID` WHERE a.`Module` = @sTraveler;
DELETE FROM `sys_acl_actions` WHERE `Module` = @sTraveler;
DELETE a FROM `sys_alerts` a JOIN `sys_alerts_handlers` h ON a.`handler_id` = h.`id` WHERE h.`name` = @sTraveler;
DELETE FROM `sys_alerts_handlers` WHERE `name` = @sTraveler;
