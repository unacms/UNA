-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- The footer's Accessibility item in the apps: NEO draws its own button for it (Increase contrast, Reduce motion).
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'accessibility' AND `active_api` = 0;
