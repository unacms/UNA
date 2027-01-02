-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

-- Seed only new actions. A repeat run must not restore grants removed by an operator.
SET @addAction = NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Module` = 'bx_groups' AND `Name` = 'create closed entry');
INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`)
SELECT 'bx_groups', 'create closed entry', NULL, '_bx_groups_acl_action_create_closed', '', 0, 1 FROM DUAL WHERE @addAction;

INSERT IGNORE INTO `sys_acl_matrix` (`IDLevel`, `IDAction`)
SELECT m.`IDLevel`, LAST_INSERT_ID()
FROM `sys_acl_actions` a JOIN `sys_acl_matrix` m ON m.`IDAction` = a.`ID`
WHERE @addAction AND a.`Module` = 'bx_groups' AND a.`Name` = 'create entry';

SET @addAction = NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Module` = 'bx_groups' AND `Name` = 'create secret entry');
INSERT INTO `sys_acl_actions` (`Module`, `Name`, `AdditionalParamName`, `Title`, `Desc`, `Countable`, `DisabledForLevels`)
SELECT 'bx_groups', 'create secret entry', NULL, '_bx_groups_acl_action_create_secret', '', 0, 1 FROM DUAL WHERE @addAction;

INSERT IGNORE INTO `sys_acl_matrix` (`IDLevel`, `IDAction`)
SELECT m.`IDLevel`, LAST_INSERT_ID()
FROM `sys_acl_actions` a JOIN `sys_acl_matrix` m ON m.`IDAction` = a.`ID`
WHERE @addAction AND a.`Module` = 'bx_groups' AND a.`Name` = 'create entry';
