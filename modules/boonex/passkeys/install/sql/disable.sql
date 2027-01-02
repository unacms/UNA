DELETE FROM `sys_objects_auths` WHERE `Name` = 'bx_passkeys';
DELETE FROM `sys_menu_items` WHERE `module` = 'bx_passkeys';
DELETE FROM `sys_alerts` WHERE `handler_id` IN (SELECT `id` FROM `sys_alerts_handlers` WHERE `name` = 'bx_passkeys');
DELETE FROM `sys_alerts_handlers` WHERE `name` = 'bx_passkeys';
