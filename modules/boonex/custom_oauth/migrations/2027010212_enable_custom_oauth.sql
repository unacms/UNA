-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
SET @sProvider := 'bx_custom_oauth';
INSERT INTO `sys_objects_auths` (`Name`, `Title`, `Link`, `Icon`, `Style`) SELECT @sProvider, '_bx_custom_oauth_sign_in', 'modules/?r=custom_oauth/start', 'key-round', '' WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_auths` WHERE `Name` = @sProvider);

SET @iAccountSection := (SELECT IFNULL(MAX(`id`), 0) FROM `sys_menu_items` WHERE `set_name` = 'sys_account_settings' AND `name` = 'account-settings-section-account');
INSERT INTO `sys_menu_items` (`parent_id`, `set_name`, `module`, `name`, `title_system`, `title`, `link`, `icon`, `visible_for_levels`, `visibility_custom`, `active`, `order`) SELECT @iAccountSection, 'sys_account_settings', @sProvider, 'custom-oauth', '_bx_custom_oauth_manage', '_bx_custom_oauth_manage', 'modules/?r=custom_oauth/manage', 'key-round', 2147483646, 'a:2:{s:6:"module";s:15:"bx_custom_oauth";s:6:"method";s:10:"can_manage";}', 1, 6 WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_account_settings' AND `name` = 'custom-oauth');

INSERT INTO `sys_alerts_handlers` (`name`, `class`, `file`) SELECT @sProvider, 'BxCustomOAuthAlerts', 'modules/boonex/custom_oauth/classes/BxCustomOAuthAlerts.php' WHERE NOT EXISTS (SELECT 1 FROM `sys_alerts_handlers` WHERE `name` = @sProvider);
SET @iHandler := (SELECT `id` FROM `sys_alerts_handlers` WHERE `name` = @sProvider);
INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`) SELECT 'account', 'delete', @iHandler WHERE NOT EXISTS (SELECT 1 FROM `sys_alerts` WHERE `handler_id` = @iHandler AND `unit` = 'account' AND `action` = 'delete');

SET @iTypeOrder := (SELECT IFNULL(MAX(`order`), 0) FROM `sys_options_types` WHERE `group` = 'modules');
INSERT INTO `sys_options_types` (`group`, `name`, `caption`, `icon`, `order`) SELECT 'modules', @sProvider, '_bx_custom_oauth', 'bx_custom_oauth@modules/boonex/custom_oauth/|std-icon.svg', @iTypeOrder + 1 WHERE NOT EXISTS (SELECT 1 FROM `sys_options_types` WHERE `name` = @sProvider);
SET @iType := (SELECT `id` FROM `sys_options_types` WHERE `name` = @sProvider);
INSERT INTO `sys_options_categories` (`type_id`, `name`, `caption`, `order`) SELECT @iType, 'bx_custom_oauth_general', '_sys_connect_adm_stg_cpt_category_general', 1 WHERE NOT EXISTS (SELECT 1 FROM `sys_options_categories` WHERE `name` = 'bx_custom_oauth_general');
SET @iCategory := (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_custom_oauth_general');
INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `info`, `type`, `check`, `check_error`, `order`, `extra`) SELECT 'bx_custom_oauth_providers', '{}', @iCategory, '_bx_custom_oauth_providers', '_bx_custom_oauth_info', 'text', 'providers', '_bx_custom_oauth_invalid', 1, '' WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_custom_oauth_providers');
