-- PAGES: config_api
UPDATE `sys_pages_blocks` SET `config_api`='{"stack_on_mobile":true}'
WHERE `module`='bx_reputation' AND `cell_id`=2 AND `config_api`=''
  AND ((`object`='bx_reputation_history' AND `title`='_bx_reputation_page_block_title_summary')
    OR (`object`='bx_reputation_info' AND `title`='_bx_reputation_page_block_title_levels'));


-- PAGES: active_api
-- Include the trigger for profile modules installed later and its existing stock copies.
UPDATE `sys_pages_blocks` SET `active_api`=1
WHERE `module`='bx_reputation' AND `active`=1 AND `active_api`=0
  AND `title_system`='_bx_reputation_page_block_title_system_summary'
  AND `title`='_bx_reputation_page_block_title_summary'
  AND `type`='service' AND `content`='a:3:{s:6:"module";s:13:"bx_reputation";s:6:"method";s:17:"get_block_summary";s:6:"params";a:1:{i:0;s:12:"{profile_id}";}}'
  AND `object` IN ('trigger_page_profile_view_entry','bx_persons_view_profile','bx_organizations_view_profile')
  AND `cell_id`=3 AND `designbox_id`=13 AND `visible_for_levels`=2147483647
  AND `config_api`='' AND `hidden_on`='' AND `title_hidden_on`='' AND `bg_hidden_on`='' AND `padding_hidden_on`='';

UPDATE `sys_pages_blocks` SET `active_api`=`active` WHERE `object`='bx_reputation_leaderboard' AND `module`='bx_reputation' AND `title`='_bx_reputation_page_block_title_leaderboard';
UPDATE `sys_pages_blocks` SET `active_api`=`active` WHERE `object`='sys_home' AND `module`='bx_reputation' AND `title_system`='_bx_reputation_page_block_title_leaderboard';
UPDATE `sys_pages_blocks` SET `active_api`=`active` WHERE `object`='bx_reputation_info' AND `module`='bx_reputation' AND `title`='_bx_reputation_page_block_title_actions';
UPDATE `sys_pages_blocks` SET `active_api`=`active` WHERE `object`='bx_reputation_info' AND `module`='bx_reputation' AND `title`='_bx_reputation_page_block_title_levels';
UPDATE `sys_pages_blocks` SET `active_api`=`active` WHERE `object`='sys_home' AND `module`='bx_reputation' AND `title_system`='_bx_reputation_page_block_title_system_summary';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reputation_leaderboard' AND `module`='bx_reputation' AND `title_system`='' AND `title`='_bx_reputation_page_block_title_leaderboard_week';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reputation_leaderboard' AND `module`='bx_reputation' AND `title_system`='' AND `title`='_bx_reputation_page_block_title_leaderboard_month';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reputation_leaderboard' AND `module`='bx_reputation' AND `title_system`='' AND `title`='_bx_reputation_page_block_title_leaderboard_all_time';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reputation_history' AND `module`='bx_reputation' AND `title_system`='' AND `title`='_bx_reputation_page_block_title_summary';
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='bx_reputation_history' AND `module`='bx_reputation' AND `title_system`='' AND `title`='_bx_reputation_page_block_title_history';


-- MENUS:

-- MENUS: config_api

-- MENUS: active_api
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reputation_submenu' AND `module`='bx_reputation' AND `name`='leaderboard';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reputation_submenu' AND `module`='bx_reputation' AND `name`='points-history';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_reputation_submenu' AND `module`='bx_reputation' AND `name`='points-info';
