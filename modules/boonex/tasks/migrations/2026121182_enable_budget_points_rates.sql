-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Tasks: what #6731 and #6750 (budget in points, usage rates) changed in enable.sql without a migration:
-- the Rates block of a context's budget page, the points column of the budget grid and the rates grid.
-- And the Tasks tab of groups and other communities, where a site lacks it.

-- PAGE: context budget administration, rates block. sys_pages_blocks has no unique key on it.
INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_tasks_context_budget_administration', 3, 'bx_tasks', '_bx_tasks_page_block_title_sys_entries_budget_in_context_rates', '_bx_tasks_page_block_title_entries_budget_in_context_rates', 11, 2147483647, 'service', 'a:3:{s:6:"module";s:8:"bx_tasks";s:6:"method";s:22:"get_block_manage_rates";s:6:"params";a:1:{i:1;s:12:"{profile_id}";}}', 0, 0, 1, 3 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_tasks_context_budget_administration' AND `module` = 'bx_tasks' AND `title_system` = '_bx_tasks_page_block_title_sys_entries_budget_in_context_rates');

-- GRIDS: budget, points
UPDATE `sys_objects_grid` SET `filter_fields` = 'text,value,points' WHERE `object` = 'bx_tasks_budget_context_administration' AND `filter_fields` = 'tbt`.`text,tt`.`title,tt`.`text';

UPDATE `sys_grid_fields` SET `width` = '25%' WHERE `object` = 'bx_tasks_budget_context_administration' AND `name` = 'profile_id' AND `width` = '30%';
UPDATE `sys_grid_fields` SET `width` = '10%', `order` = 6 WHERE `object` = 'bx_tasks_budget_context_administration' AND `name` = 'date' AND `width` = '15%' AND `order` = 5;
UPDATE `sys_grid_fields` SET `order` = 7 WHERE `object` = 'bx_tasks_budget_context_administration' AND `name` = 'actions' AND `order` = 6;

INSERT IGNORE INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `translatable`, `chars_limit`, `params`, `order`) VALUES
('bx_tasks_budget_context_administration', 'points', '_bx_tasks_grid_column_title_bdt_points', '10%', 0, 0, '', 5);

-- GRIDS: rates
INSERT IGNORE INTO `sys_objects_grid` (`object`, `source_type`, `source`, `table`, `field_id`, `field_order`, `field_active`, `paginate_url`, `paginate_per_page`, `paginate_simple`, `paginate_get_start`, `paginate_get_per_page`, `filter_fields`, `filter_fields_translatable`, `filter_mode`, `sorting_fields`, `sorting_fields_translatable`, `visible_for_levels`, `override_class_name`, `override_class_file`) VALUES
('bx_tasks_rates_context_administration', 'Sql', 'SELECT * FROM `bx_tasks_budget_usage_rates` WHERE 1 ', 'bx_tasks_budget_usage_rates', 'id', '', '', '', 50, NULL, 'start', '', '', '', 'like', '', '', 2147483647, 'BxTasksGridRatesContextAdministration', 'modules/boonex/tasks/classes/BxTasksGridRatesContextAdministration.php');

INSERT IGNORE INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `translatable`, `chars_limit`, `params`, `order`) VALUES
('bx_tasks_rates_context_administration', 'checkbox', '_sys_select', '2%', 0, 0, '', 1),
('bx_tasks_rates_context_administration', 'profile_id', '_bx_tasks_grid_column_title_rt_profile_id', '70%', 0, 0, '', 2),
('bx_tasks_rates_context_administration', 'rate', '_bx_tasks_grid_column_title_rt_rate', '10%', 0, 0, '', 3),
('bx_tasks_rates_context_administration', 'actions', '', '18%', 0, '', '', 4);

INSERT IGNORE INTO `sys_grid_actions` (`object`, `type`, `name`, `title`, `icon`, `icon_only`, `confirm`, `order`) VALUES
('bx_tasks_rates_context_administration', 'independent', 'add', '_bx_tasks_grid_action_title_rt_add', '', 0, 0, 1),
('bx_tasks_rates_context_administration', 'single', 'edit', '_bx_tasks_grid_action_title_rt_edit', 'pencil-alt', 1, 0, 1),
('bx_tasks_rates_context_administration', 'single', 'delete', '_bx_tasks_grid_action_title_rt_delete', 'remove', 1, 1, 2);

-- MENU: the Tasks tab of a community. A community module gets the items of trigger_group_view_submenu
-- when it or Tasks is enabled (BxDolMenu::processMenuTrigger); a site where that did not happen has no
-- Tasks tab, and tasks-context opens only from a task. The sets are those that already have the items of
-- this trigger of two or more other modules (a profile's menu may share one item name with it); the order
-- is the next one, as processMenuTrigger gives it.
INSERT INTO `sys_menu_items` (`parent_id`, `set_name`, `module`, `name`, `title_system`, `title`, `title_attr`, `info`, `link`, `onclick`, `target`, `area_label`, `icon`, `icon_only`, `addon`, `addon_cache`, `markers`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `visibility_custom`, `hidden_on`, `hidden_on_cxt`, `hidden_on_pt`, `hidden_on_col`, `config_api`, `primary`, `collapsed`, `persistent`, `active`, `active_api`, `copyable`, `editable`, `order`)
SELECT `t`.`parent_id`, `s`.`set_name`, `t`.`module`, `t`.`name`, `t`.`title_system`, `t`.`title`, `t`.`title_attr`, `t`.`info`, `t`.`link`, `t`.`onclick`, `t`.`target`, `t`.`area_label`, `t`.`icon`, `t`.`icon_only`, `t`.`addon`, `t`.`addon_cache`, `t`.`markers`, `t`.`submenu_object`, `t`.`submenu_popup`, `t`.`visible_for_levels`, `t`.`visibility_custom`, `t`.`hidden_on`, `t`.`hidden_on_cxt`, `t`.`hidden_on_pt`, `t`.`hidden_on_col`, `t`.`config_api`, `t`.`primary`, `t`.`collapsed`, `t`.`persistent`, `t`.`active`, `t`.`active_api`, `t`.`copyable`, `t`.`editable`, (SELECT IFNULL(MAX(`o`.`order`), 0) + 1 FROM `sys_menu_items` AS `o` WHERE `o`.`set_name` = `s`.`set_name` AND `o`.`active` = 1 AND `o`.`order` != 9999)
FROM `sys_menu_items` AS `t`
INNER JOIN (
    SELECT `m`.`set_name` FROM `sys_menu_items` AS `m`
    INNER JOIN `sys_menu_items` AS `tr` ON `tr`.`set_name` = 'trigger_group_view_submenu' AND `tr`.`module` = `m`.`module` AND `tr`.`name` = `m`.`name`
    WHERE `m`.`set_name` NOT LIKE 'trigger\_%' AND `m`.`module` != 'bx_tasks'
    GROUP BY `m`.`set_name`
    HAVING COUNT(DISTINCT `m`.`module`) > 1
) AS `s`
WHERE `t`.`set_name` = 'trigger_group_view_submenu' AND `t`.`module` = 'bx_tasks' AND `t`.`name` = 'tasks-context'
    AND NOT EXISTS (SELECT 1 FROM `sys_menu_items` AS `x` WHERE `x`.`set_name` = `s`.`set_name` AND `x`.`name` = 'tasks-context');
