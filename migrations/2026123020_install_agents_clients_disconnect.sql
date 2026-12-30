-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Account settings > Connectors: an assistant is disconnected from its own list
INSERT INTO `sys_grid_actions` (`object`, `type`, `name`, `title`, `icon`, `icon_only`, `confirm`, `order`)
SELECT 'sys_grid_agents_clients', 'single', 'delete', '_sys_agents_clients_btn_disconnect', 'x', 1, 1, 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_actions` WHERE `object` = 'sys_grid_agents_clients' AND `type` = 'single' AND `name` = 'delete');
