-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
SET @shareEmailAction = (SELECT MIN(`ID`) FROM `sys_acl_actions` WHERE `Module` = 'system' AND `Name` = 'share by email');
INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`)
SELECT 'system', 'share by email', NULL, '_sys_share_email', '', 1, 3 FROM DUAL
WHERE @shareEmailAction IS NULL;

INSERT INTO `sys_acl_matrix` (`IDLevel`, `IDAction`, `AllowedCount`, `AllowedPeriodLen`)
SELECT l.`ID`, a.`ID`, 5, 1 FROM `sys_acl_levels` l CROSS JOIN `sys_acl_actions` a
WHERE a.`Module` = 'system' AND a.`Name` = 'share by email' AND @shareEmailAction IS NULL
AND l.`Name` IN ('_adm_prm_txt_level_standard', '_adm_prm_txt_level_premium', '_adm_prm_txt_level_moderator', '_adm_prm_txt_level_administrator');

INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_social_sharing', 'system', 'social-sharing-email', '_sys_share_email', '_sys_share_email', 'javascript:void(0)', 'oBxDolPage.shareEmail(this, ''{url_encoded}''); return false;', '', 'mail', '', 2147483647, 1, 0, 6 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_social_sharing' AND `name` = 'social-sharing-email');
