-- UNA-Migration-Scope: install
-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- Only new registrations which omit is_undo inherit the new default.
ALTER TABLE `sys_objects_score` ALTER COLUMN `is_undo` SET DEFAULT 1;
