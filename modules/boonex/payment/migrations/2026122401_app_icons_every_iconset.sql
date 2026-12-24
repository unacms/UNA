-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'shopping-cart' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'system' AND `name` = 'cart' AND `icon` = 'cart-plus';
UPDATE `sys_menu_items` SET `icon` = 'shopping-cart' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'system' AND `name` = 'orders' AND `icon` = 'cart-arrow-down';
UPDATE `sys_menu_items` SET `icon` = 'shopping-cart col-green3' WHERE `set_name` = 'sys_account_dashboard' AND `module` = 'system' AND `name` = 'dashboard-orders' AND `icon` = 'cart-arrow-down col-green3';
