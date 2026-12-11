-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- "Your account was deleted" email, sent when a member deletes their own account. sys_email_templates has no
-- unique key on the name, so INSERT IGNORE would add it again on every run.
INSERT INTO `sys_email_templates` (`Module`, `NameSystem`, `Name`, `Subject`, `Body`)
SELECT 'system', '_sys_et_txt_name_system_account_deleted', 't_AccountDeleted', '_sys_et_txt_subject_account_deleted', '_sys_et_txt_body_account_deleted' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 't_AccountDeleted');
