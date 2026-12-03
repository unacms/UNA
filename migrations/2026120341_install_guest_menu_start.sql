-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Site menu for visitors: next to the logo (Menu alignment: start) and without Home, since the logo goes home.
-- The alignment changes only where visitors have Site menu and it is still the shipped centre.
SET @sVisitorMenu = (SELECT `value` FROM `sys_options` WHERE `name` = 'sys_header_menu_standard_visitor' LIMIT 1);
UPDATE `sys_options` SET `value` = 'start' WHERE `name` = 'sys_header_align_standard_visitor' AND `value` = 'center' AND @sVisitorMenu = 'site';
UPDATE `sys_menu_items` SET `active` = 0 WHERE `set_name` = 'sys_site_visitor' AND `module` = 'system' AND `name` = 'home' AND `active` = 1;
