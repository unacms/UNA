-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- The footer's Contact in the apps, as on the site.
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'sys_footer' AND `module` = 'bx_contact' AND `name` = 'contact' AND `active_api` = 0;
