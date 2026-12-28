-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- Dashboard links follow the intersection of the page and grid permissions.
SET @iToolsOrder = (SELECT IFNULL(MAX(`order`), 0) FROM `sys_menu_items` WHERE `set_name`='sys_account_dashboard_manage_tools');
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `target`, `icon`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_account_dashboard_manage_tools', `p`.`module`, `p`.`uri`, `p`.`title_system`, `p`.`title`, `p`.`url`, '_self', `t`.`icon`, `p`.`visible_for_levels` & `g`.`visible_for_levels`, 1, 0, @iToolsOrder + `t`.`position`
FROM (
    SELECT 'bx_antispam_block_log' AS `page`, 'bx_antispam_grid_block_log' AS `grid`, 'shield-alert' AS `icon`, 1 AS `position`
    UNION ALL SELECT 'bx_antispam_ip_table', 'bx_antispam_grid_ip_table', 'network', 2
    UNION ALL SELECT 'bx_antispam_dnsbl', 'bx_antispam_grid_dnsbl', 'list-filter', 3
) AS `t`
INNER JOIN `sys_objects_page` AS `p` ON `p`.`object`=`t`.`page` AND `p`.`module`='bx_antispam'
INNER JOIN `sys_objects_grid` AS `g` ON `g`.`object`=`t`.`grid`
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` AS `m` WHERE `m`.`set_name`='sys_account_dashboard_manage_tools' AND (`m`.`name`=`p`.`uri` OR `m`.`link`=`p`.`url`));
