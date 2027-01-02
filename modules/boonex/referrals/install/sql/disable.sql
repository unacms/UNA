SET @sReferrals = 'bx_referrals';
DELETE FROM `sys_pages_blocks` WHERE `module` = @sReferrals;
DELETE FROM `sys_objects_page` WHERE `module` = @sReferrals;
DELETE FROM `sys_menu_items` WHERE `module` = @sReferrals;
DELETE m FROM `sys_acl_matrix` m JOIN `sys_acl_actions` a ON m.`IDAction` = a.`ID` WHERE a.`Module` = @sReferrals;
DELETE FROM `sys_acl_actions` WHERE `Module` = @sReferrals;
DELETE a FROM `sys_alerts` a JOIN `sys_alerts_handlers` h ON a.`handler_id` = h.`id` WHERE h.`name` = @sReferrals;
DELETE FROM `sys_alerts_handlers` WHERE `name` = @sReferrals;
