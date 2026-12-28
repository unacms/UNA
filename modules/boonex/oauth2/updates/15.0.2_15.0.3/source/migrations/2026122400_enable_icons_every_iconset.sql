-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_pages_blocks` SET `icon` = 'key-round' WHERE `object` = 'bx_oauth_authorization' AND `module` = 'bx_oauth' AND `title_system` = '' AND `title` = '_bx_oauth_authorization' AND `type` = 'service' AND `content` = 'a:2:{s:6:\"module\";s:8:\"bx_oauth\";s:6:\"method\";s:13:\"authorization\";}' AND `icon` = '';
