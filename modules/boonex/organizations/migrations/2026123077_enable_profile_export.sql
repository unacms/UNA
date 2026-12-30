-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_grid_actions` (`object`, `type`, `name`, `title`, `icon`, `icon_only`, `confirm`, `order`)
SELECT 'bx_organizations_administration', 'bulk', 'export_selected_profiles', '_sys_profile_export_selected', 'download', 0, 0, 4
WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_actions` WHERE `object` = 'bx_organizations_administration' AND `type` = 'bulk' AND `name` = 'export_selected_profiles');

INSERT INTO `sys_grid_actions` (`object`, `type`, `name`, `title`, `icon`, `icon_only`, `confirm`, `order`)
SELECT 'bx_organizations_administration', 'independent', 'export_all_profiles', '_sys_profile_export_all', 'download', 0, 0, 1
WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_actions` WHERE `object` = 'bx_organizations_administration' AND `type` = 'independent' AND `name` = 'export_all_profiles');
