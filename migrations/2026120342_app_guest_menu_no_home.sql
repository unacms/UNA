-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Site menu for visitors in the apps: no Home, the logo goes home.
UPDATE `sys_menu_items` SET `active_api` = 0 WHERE `set_name` = 'sys_site_visitor' AND `module` = 'system' AND `name` = 'home' AND `active_api` = 1;
