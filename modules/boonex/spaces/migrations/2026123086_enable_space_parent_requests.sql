-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_email_templates` (`Module`, `NameSystem`, `Name`, `Subject`, `Body`)
SELECT 'bx_spaces', '_bx_spaces_email_parent_request', 'bx_spaces_parent_request', '_bx_spaces_email_parent_request_subject', '_bx_spaces_email_parent_request_body'
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'bx_spaces_parent_request');
