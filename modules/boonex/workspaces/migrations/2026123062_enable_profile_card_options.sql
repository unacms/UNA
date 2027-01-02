-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `icon`, `visible_for_levels`, `active`, `copyable`, `editable`, `order`)
SELECT `set_name`, `module`, 'country', '_sys_menu_item_title_system_sm_country', '_sys_menu_item_title_sm_country', '', 2147483647, 0, 0, 1, 53 FROM `sys_menu_sets`
WHERE `set_name` = 'bx_workspaces_snippet_meta' AND `module` = 'bx_workspaces'
  AND NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_workspaces_snippet_meta' AND `name` = 'country');
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `icon`, `visible_for_levels`, `active`, `copyable`, `editable`, `order`)
SELECT `set_name`, `module`, 'country-city', '_sys_menu_item_title_system_sm_country_city', '_sys_menu_item_title_sm_country_city', '', 2147483647, 0, 0, 1, 54 FROM `sys_menu_sets`
WHERE `set_name` = 'bx_workspaces_snippet_meta' AND `module` = 'bx_workspaces'
  AND NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_workspaces_snippet_meta' AND `name` = 'country-city');
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `icon`, `visible_for_levels`, `active`, `copyable`, `editable`, `order`)
SELECT `set_name`, `module`, 'message', '_sys_menu_item_title_sm_message', '_sys_menu_item_title_sm_message', 'messages-square', 2147483646, 0, 0, 1, 56 FROM `sys_menu_sets`
WHERE `set_name` = 'bx_workspaces_snippet_meta' AND `module` = 'bx_workspaces'
  AND NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_workspaces_snippet_meta' AND `name` = 'message');
