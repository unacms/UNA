-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

SET @newSearchAction = NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Module` = 'bx_organizations' AND `Name` = 'custom search');
INSERT INTO `sys_acl_actions` (`Module`, `Name`, `Title`, `Desc`, `Countable`, `DisabledForLevels`)
SELECT 'bx_organizations', 'custom search', '_sys_acl_action_custom_search', '', 1, 0 FROM DUAL WHERE @newSearchAction;
INSERT INTO `sys_acl_matrix` (`IDLevel`, `IDAction`)
SELECT `ID`, LAST_INSERT_ID() FROM `sys_acl_levels` WHERE @newSearchAction;
