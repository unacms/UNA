-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Visitor toolbar in the apps: Search, Sign in and Sign up.
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'sys_toolbar_visitor' AND `module` = 'system' AND `name` IN ('search', 'login', 'create-account') AND `active_api` = 0;
