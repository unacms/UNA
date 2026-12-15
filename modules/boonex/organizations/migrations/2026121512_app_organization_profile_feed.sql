-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- The RC4 web feed has designbox 0 until the Timeline header migration changes it to 14.
-- When Organisations was installed last, the profile trigger recreated only the web feed.
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `class`, `submenu`, `tabs`, `async`, `visible_for_levels`, `hidden_on`, `type`, `content`, `content_empty`, `text`, `text_updated`, `help`, `cache_lifetime`, `config_api`, `deletable`, `copyable`, `active`, `active_api`, `order`) SELECT 'bx_organizations_view_profile', 1, 'bx_timeline', '_bx_timeline_page_block_title_system_view_profile', '', 0, '', '', 0, 0, 2147483647, '', 'service', 'a:3:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:22:"get_block_view_profile";s:6:"params";a:1:{i:0;s:6:"{type}";}}', '', '', 0, '', 0, '', 1, 0, 0, 1, 0
FROM DUAL WHERE EXISTS (SELECT 1 FROM `sys_modules` WHERE `name`='bx_timeline' AND `enabled`=1 AND `sync_app`=1)
  AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object`='bx_organizations_view_profile' AND `module`='bx_timeline' AND `title_system`='_bx_timeline_page_block_title_system_view_profile' AND `title`='')
  AND EXISTS (SELECT 1 FROM `sys_pages_blocks` AS w WHERE w.`object`='bx_organizations_view_profile' AND w.`module`='bx_timeline'
  AND w.`title_system`='_bx_timeline_page_block_title_system_view_profile'
  AND w.`title`='_bx_timeline_page_block_title_view_profile'
  AND w.`type`='service'
  AND w.`content`='a:3:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:22:"get_block_view_profile";s:6:"params";a:1:{i:0;s:6:"{type}";}}'
  AND w.`cell_id`=2 AND w.`designbox_id` IN (0, 14) AND w.`active`=1 AND w.`active_api`=0
  AND w.`visible_for_levels`=2147483647 AND w.`hidden_on`='' AND COALESCE(w.`config_api`, '')='');

-- Keep the app feed in the top cell and the web feed in the centre cell.
UPDATE `sys_pages_blocks` AS w
JOIN `sys_pages_blocks` AS a ON a.`object`=w.`object` AND a.`module`=w.`module`
    AND a.`title_system`=w.`title_system` AND a.`type`=w.`type` AND a.`content`=w.`content`
SET w.`active_api`=0
WHERE w.`object`='bx_organizations_view_profile' AND w.`module`='bx_timeline'
  AND w.`title_system`='_bx_timeline_page_block_title_system_view_profile'
  AND w.`title`='_bx_timeline_page_block_title_view_profile' AND a.`title`=''
  AND w.`type`='service'
  AND w.`content`='a:3:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:22:"get_block_view_profile";s:6:"params";a:1:{i:0;s:6:"{type}";}}'
  AND w.`cell_id`=2 AND w.`designbox_id` IN (0, 14) AND w.`active`=1 AND w.`active_api`=1
  AND a.`cell_id`=1 AND a.`designbox_id`=0 AND a.`active`=0 AND a.`active_api`=1
  AND w.`visible_for_levels`=2147483647 AND a.`visible_for_levels`=2147483647
  AND w.`hidden_on`='' AND a.`hidden_on`=''
  AND COALESCE(w.`config_api`, '')='' AND COALESCE(a.`config_api`, '')=''
  AND EXISTS (SELECT 1 FROM `sys_modules` WHERE `name`='bx_timeline' AND `enabled`=1 AND `sync_app`=1);
