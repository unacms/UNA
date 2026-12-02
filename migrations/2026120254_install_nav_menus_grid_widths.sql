-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Studio > Navigation > Menus: a wider name column, for the description under each menu's name.
-- Each width changes only while it is the installed one.
UPDATE `sys_grid_fields` SET `width` = '8%' WHERE `object` = 'sys_studio_nav_menus' AND `name` = 'switcher' AND `width` = '10%';
UPDATE `sys_grid_fields` SET `width` = '34%' WHERE `object` = 'sys_studio_nav_menus' AND `name` = 'title' AND `width` = '17%';
UPDATE `sys_grid_fields` SET `width` = '13%' WHERE `object` = 'sys_studio_nav_menus' AND `name` = 'set_title' AND `width` = '17%';
UPDATE `sys_grid_fields` SET `width` = '7%' WHERE `object` = 'sys_studio_nav_menus' AND `name` = 'items' AND `width` = '10%';
UPDATE `sys_grid_fields` SET `width` = '13%' WHERE `object` = 'sys_studio_nav_menus' AND `name` = 'template_title' AND `width` = '17%';
UPDATE `sys_grid_fields` SET `width` = '10%' WHERE `object` = 'sys_studio_nav_menus' AND `name` = 'module' AND `width` = '12%';
UPDATE `sys_grid_fields` SET `width` = '15%' WHERE `object` = 'sys_studio_nav_menus' AND `name` = 'actions' AND `width` = '17%';
