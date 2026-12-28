-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'at-sign' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_accounts' AND `name` = 'accounts-administration' AND `icon` = 'at';

