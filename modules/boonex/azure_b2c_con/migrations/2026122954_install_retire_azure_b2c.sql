-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

UPDATE `sys_modules` SET `deprecated` = 1, `replaced_by` = 'bx_azrcon'
WHERE `name` = 'bx_azrb2c' AND `deprecated` = 0;
