-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_organizations_view_profile', 2, 'bx_organizations', '', '_bx_orgs_page_block_title_profile_calendar', 13, 2147483647, 'service', 'a:2:{s:6:"module";s:16:"bx_organizations";s:6:"method";s:15:"entity_calendar";}', 0, 0, 0, 4
FROM DUAL
WHERE EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object` = 'bx_organizations_view_profile')
  AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_organizations_view_profile'
    AND `module` = 'bx_organizations' AND (`title` = '_bx_orgs_page_block_title_profile_calendar' OR `content` LIKE '%"entity_calendar"%'));
