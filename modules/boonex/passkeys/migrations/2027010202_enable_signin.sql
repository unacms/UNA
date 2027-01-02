-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_objects_auths` (`Name`, `Title`, `Link`, `Icon`, `Style`) SELECT 'bx_passkeys', '_bx_passkeys_sign_in', 'modules/?r=passkeys/start', 'key-round', '' WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_auths` WHERE `Name` = 'bx_passkeys');

SET @iAccountSection := (SELECT IFNULL(MAX(`id`), 0) FROM `sys_menu_items` WHERE `set_name` = 'sys_account_settings' AND `name` = 'account-settings-section-account');
INSERT INTO `sys_menu_items` (`parent_id`, `set_name`, `module`, `name`, `title_system`, `title`, `link`, `icon`, `visible_for_levels`, `active`, `order`) SELECT @iAccountSection, 'sys_account_settings', 'bx_passkeys', 'passkeys', '_bx_passkeys', '_bx_passkeys', 'modules/?r=passkeys/manage', 'key-round', 2147483646, 1, 5 WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_account_settings' AND `name` = 'passkeys');

INSERT INTO `sys_alerts_handlers` (`name`, `class`, `file`) SELECT 'bx_passkeys', 'BxPasskeysAlerts', 'modules/boonex/passkeys/classes/BxPasskeysAlerts.php' WHERE NOT EXISTS (SELECT 1 FROM `sys_alerts_handlers` WHERE `name` = 'bx_passkeys');

SET @iPasskeys := (SELECT `id` FROM `sys_alerts_handlers` WHERE `name` = 'bx_passkeys');
INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`) SELECT 'account', 'delete', @iPasskeys WHERE NOT EXISTS (SELECT 1 FROM `sys_alerts` WHERE `handler_id` = @iPasskeys AND `unit` = 'account' AND `action` = 'delete');
