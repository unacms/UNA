-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'shield-alt' WHERE `set_name` = 'sys_account_settings' AND `module` = 'bx_acl' AND `name` = 'acl-view' AND `icon` = 'shield-alt col-red2';
