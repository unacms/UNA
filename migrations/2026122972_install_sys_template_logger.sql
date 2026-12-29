-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Register the sys_template logger object the template error handlers log to. Without it
-- BxDolLogs returns false and 'Cannot parse ... Keys' messages are dropped silently.
-- sys_objects_logs has no unique key on `object`, so INSERT IGNORE would not be enough.

INSERT INTO `sys_objects_logs` (`object`, `module`, `logs_storage`, `title`, `active`, `class_name`, `class_file`)
SELECT 'sys_template', 'system', 'Auto', '_sys_log_template', 1, '', '' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_logs` WHERE `object` = 'sys_template');
