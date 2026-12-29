-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'eclipse' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'color_scheme' AND `icon` = 'adjust';
UPDATE `sys_menu_items` SET `icon` = 'volume-2' WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'sounds' AND `icon` = 'volume-up';
