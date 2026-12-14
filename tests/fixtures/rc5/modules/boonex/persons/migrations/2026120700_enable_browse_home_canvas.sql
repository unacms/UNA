-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Switch bx_persons_home primary browse_recent_profiles block to canvas-direct (designbox_id = 0).

UPDATE `sys_pages_blocks`
SET `designbox_id` = 0
WHERE `object` = 'bx_persons_home'
  AND `module` = 'bx_persons'
  AND `content` LIKE '%browse_recent_profiles%'
  AND `designbox_id` = 11;
