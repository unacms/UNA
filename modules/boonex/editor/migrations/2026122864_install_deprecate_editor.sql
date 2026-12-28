-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Leave the editor registration, toolbar settings and current choice intact.
UPDATE `sys_modules` SET `preview` = 0, `deprecated` = 1, `replaced_by` = 'system'
WHERE `name` = 'bx_editor' AND `deprecated` = 0;
