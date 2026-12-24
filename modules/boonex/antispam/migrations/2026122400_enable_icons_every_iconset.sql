-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_antispam_grid_dnsbl' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_antispam_grid_ip_table' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_antispam_grid_ip_table' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove';
