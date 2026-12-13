-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Tasks: the Rates block of a context's budget page in the apps (#6750 changed enable-app.sql without a migration),
-- and the Tasks tab of groups and spaces in the apps, as enable-app.sql has it, for the tab 2026121182 may add.
UPDATE `sys_pages_blocks` SET `active_api` = 1 WHERE `object` = 'bx_tasks_context_budget_administration' AND `module` = 'bx_tasks' AND `title_system` = '_bx_tasks_page_block_title_sys_entries_budget_in_context_rates' AND `title` = '_bx_tasks_page_block_title_entries_budget_in_context_rates' AND `active_api` = 0;
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` IN ('bx_groups_view_submenu', 'bx_spaces_view_submenu') AND `module` = 'bx_tasks' AND `name` = 'tasks-context' AND `active_api` = 0;
