-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Site menu in the apps: its links, with Sign in and Sign up as buttons, as Main menu has them.
UPDATE `sys_menu_items` SET `config_api`='{"button":true}' WHERE `set_name`='sys_site_visitor' AND `module`='system' AND `name` IN ('login', 'create-account');
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_visitor' AND `module`='system' AND `name`='home';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_visitor' AND `module`='system' AND `name`='about';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_visitor' AND `module`='system' AND `name`='login';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_site_visitor' AND `module`='system' AND `name`='create-account';
