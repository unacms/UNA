-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

UPDATE `sys_modules` SET `title` = 'Members Map'
WHERE `name` = 'bx_mapshow' AND BINARY `title` = 'Map';
