-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install

UPDATE `sys_objects_grid` SET `field_id`='id'
WHERE `object`='sys_cmts_administration' AND `table`='sys_cmts_ids' AND `field_id`='cmt_id' AND `field_active`='status_admin';
