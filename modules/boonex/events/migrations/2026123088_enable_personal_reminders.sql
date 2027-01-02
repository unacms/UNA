-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `hidden_on`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_events_view_profile', 3, 'bx_events', '', '_bx_events_personal_reminder', 11, '', 2147483646, 'service', 'a:3:{s:6:"module";s:9:"bx_events";s:6:"method";s:17:"personal_reminder";s:6:"params";a:1:{i:0;s:12:"{content_id}";}}', 0, 0, 1, 4
FROM DUAL
WHERE EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object` = 'bx_events_view_profile')
  AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_events_view_profile'
    AND `module` = 'bx_events' AND (`title` = '_bx_events_personal_reminder' OR `content` LIKE '%"personal_reminder"%'));
