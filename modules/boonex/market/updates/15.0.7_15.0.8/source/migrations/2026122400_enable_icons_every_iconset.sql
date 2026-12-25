-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'package-plus' WHERE `set_name` = 'bx_market_my' AND `module` = 'bx_market' AND `name` = 'create-product' AND `icon` = 'plus';
