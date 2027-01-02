-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

INSERT INTO `sys_grid_actions` (`object`, `type`, `name`, `title`, `icon`, `confirm`, `order`)
SELECT 'sys_studio_acl_actions', 'single', 'levels', '', 'users-round', 0, 2
WHERE NOT EXISTS (
    SELECT 1 FROM `sys_grid_actions`
    WHERE `object` = 'sys_studio_acl_actions' AND `type` = 'single' AND `name` = 'levels'
);
