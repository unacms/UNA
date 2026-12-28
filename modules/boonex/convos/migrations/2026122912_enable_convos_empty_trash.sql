-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_grid_actions` (`object`, `type`, `name`, `title`, `icon`, `confirm`, `order`)
SELECT 'bx_convos', 'independent', 'empty_trash', '_bx_cnv_grid_action_empty_trash', '', 1, 2
WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_actions` WHERE `object` = 'bx_convos' AND `type` = 'independent' AND `name` = 'empty_trash');
