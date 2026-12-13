-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Switch bx_organizations_home primary browse_recent_profiles block to canvas-direct (designbox_id = 0)
-- and place Follow (obj-subscriptions) ahead of Add friend (obj-friends) so cards pair Join with Follow.

UPDATE `sys_pages_blocks`
SET `designbox_id` = 0
WHERE `object` = 'bx_organizations_home'
  AND `module` = 'bx_organizations'
  AND `content` LIKE '%browse_recent_profiles%'
  AND `designbox_id` = 11;

UPDATE `sys_menu_items`
SET `order` = 62
WHERE `set_name` = 'bx_organizations_snippet_meta'
  AND `module` = 'bx_organizations'
  AND `name` = 'obj-subscriptions'
  AND `order` = 75;
