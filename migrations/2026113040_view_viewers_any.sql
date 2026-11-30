-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Views: who viewed any content is its own ACL action, for moderators, administrators and premium members.
-- sys_acl_actions has no unique key on the name, so the row is added only when it is missing.
INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`)
SELECT 'system', 'view_view_viewers', NULL, '_sys_acl_action_view_view_viewers', '', 0, 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Module` = 'system' AND `Name` = 'view_view_viewers');

SET @iIdActionViewViewViewersAll = (SELECT `ID` FROM `sys_acl_actions` WHERE `Module` = 'system' AND `Name` = 'view_view_viewers' LIMIT 1);

-- sys_acl_matrix has its primary key on (IDLevel, IDAction); a level the site removed is skipped.
INSERT IGNORE INTO `sys_acl_matrix` (`IDLevel`, `IDAction`)
SELECT `ID`, @iIdActionViewViewViewersAll FROM `sys_acl_levels` WHERE `ID` IN (7, 8, 9);
