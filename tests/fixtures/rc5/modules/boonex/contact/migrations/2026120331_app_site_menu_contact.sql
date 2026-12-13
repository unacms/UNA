-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Site menu's Contact in the apps.
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_visitor' AND `module`='bx_contact' AND `name`='contact';
