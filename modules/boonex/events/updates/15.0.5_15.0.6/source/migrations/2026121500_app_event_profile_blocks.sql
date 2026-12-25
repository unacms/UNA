-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

UPDATE `sys_pages_blocks` SET `active_api`=1
WHERE `object`='bx_events_view_profile' AND `module`='bx_events'
  AND `title_system`='' AND `title`='_bx_events_page_block_title_profile_description'
  AND `type`='service' AND `active`=1 AND `active_api`=0 AND COALESCE(`config_api`, '')='';

UPDATE `sys_pages_blocks` SET `active_api`=1
WHERE `object`='bx_events_view_profile' AND `module`='system'
  AND `title_system`='_sys_page_block_title_sys_create_post_context' AND `title`='_sys_page_block_title_create_post_context'
  AND `type`='service' AND `active`=1 AND `active_api`=0 AND COALESCE(`config_api`, '')=''
  AND EXISTS (SELECT 1 FROM `sys_modules` WHERE `name`='bx_timeline' AND `enabled`=1 AND `sync_app`=1);

UPDATE `sys_pages_blocks` SET `active_api`=1
WHERE `object`='bx_events_view_profile' AND `module`='bx_timeline'
  AND `title_system`='_bx_timeline_page_block_title_system_view_profile' AND `title`='_bx_timeline_page_block_title_view_profile'
  AND `type`='service' AND `active`=1 AND `active_api`=0 AND COALESCE(`config_api`, '')=''
  AND EXISTS (SELECT 1 FROM `sys_modules` WHERE `name`='bx_timeline' AND `enabled`=1 AND `sync_app`=1);
