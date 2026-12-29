-- PAGES: config_api
UPDATE `sys_pages_blocks` SET `config_api`='{"stack_on_mobile":true}'
WHERE `module`='bx_reputation' AND `cell_id`=2 AND `config_api`=''
  AND ((`object`='bx_reputation_history' AND `title`='_bx_reputation_page_block_title_summary')
    OR (`object`='bx_reputation_info' AND `title`='_bx_reputation_page_block_title_levels'));


-- PAGES: active_api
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
