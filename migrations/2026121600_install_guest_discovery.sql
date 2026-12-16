-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Keep existing handlers, including routes disabled by the operator.

INSERT INTO `sys_rewrite_rules` (`preg`, `service`, `active`)
SELECT '^llms\\.txt$', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:8:"llms_txt";s:6:"params";a:0:{}}', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_rewrite_rules` WHERE `preg` = '^llms\\.txt$');

INSERT INTO `sys_rewrite_rules` (`preg`, `service`, `active`)
SELECT '^\\.well-known/ard\\.json$', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:8:"ard_json";s:6:"params";a:0:{}}', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_rewrite_rules` WHERE `preg` = '^\\.well-known/ard\\.json$');
