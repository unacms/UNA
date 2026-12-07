-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- The footer's Edit mode switch in the apps too: NEO shows it beside Sounds and Accessibility for the operator who may
-- edit in place. Only while it is still off in the apps.

UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'edit_mode' AND `active_api` = 0;
