-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Only the two original blocks behind the existing Jobs invite and paid join actions.
UPDATE `sys_pages_blocks` SET `active_api` = 1
  WHERE `module` = 'bx_jobs' AND `type` = 'service' AND `active` = 1 AND `active_api` = 0
    AND `cell_id` = 1 AND `designbox_id` = 11 AND `visible_for_levels` = 2147483647
    AND `title_system` = '' AND `config_api` = '' AND `hidden_on` = ''
    AND `copyable` = 0 AND `deletable` = 0 AND `class` = '' AND `submenu` = ''
    AND `title_hidden_on` = '' AND `bg_hidden_on` = '' AND `padding_hidden_on` = ''
    AND `title_size` = '' AND `padding_size` = '' AND `description` = '' AND `icon` = '' AND `header_icon` = ''
    AND (
      (`object` = 'bx_jobs_invite' AND `order` = 0 AND `title` = '_bx_jobs_page_block_title_invite_to_job'
       AND BINARY `content` = 'a:2:{s:6:"module";s:7:"bx_jobs";s:6:"method";s:13:"entity_invite";}')
      OR
      (`object` = 'bx_jobs_join_profile' AND `order` = 0 AND `title` = '_bx_jobs_page_block_title_join_profile'
       AND BINARY `content` = 'a:3:{s:6:"module";s:7:"bx_jobs";s:6:"method";s:11:"entity_join";s:6:"params";a:1:{i:0;s:12:"{profile_id}";}}')
    );
