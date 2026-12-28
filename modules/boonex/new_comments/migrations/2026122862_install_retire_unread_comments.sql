-- UNA-Migration-Scope: install
-- UNA-Migration-Min-System-Version: 15.0.0-RC5

UPDATE `sys_modules` SET `deprecated` = 1, `replaced_by` = 'system' WHERE `name` = 'bx_new_comments' AND `deprecated` = 0;
