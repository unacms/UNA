SET @sPasskeysModule := 'bx_passkeys';
DELETE FROM `sys_objects_auths` WHERE `Name` = @sPasskeysModule;
DELETE FROM `sys_menu_items` WHERE `module` = @sPasskeysModule;
DELETE FROM `sys_alerts` WHERE `handler_id` IN (SELECT `id` FROM `sys_alerts_handlers` WHERE `name` = @sPasskeysModule);
DELETE FROM `sys_alerts_handlers` WHERE `name` = @sPasskeysModule;
