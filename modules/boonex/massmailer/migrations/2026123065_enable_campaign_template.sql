-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_grid_actions` (`object`, `type`, `name`, `title`, `icon`, `icon_only`, `confirm`, `order`)
SELECT 'bx_massmailer_campaigns', 'single', 'template', '_bx_massmailer_grid_action_title_adm_template', 'file-plus', 1, 0, 3
WHERE NOT EXISTS (
    SELECT 1 FROM `sys_grid_actions`
    WHERE `object` = 'bx_massmailer_campaigns' AND `type` = 'single' AND `name` = 'template'
);
