-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026111911_email_layout_en 2026112010_neutral_menu_icons 2026112079_english_grammar_en 2026112093_menu_title_en 2026112133_create_profile_info 2026112134_create_profile_info_en 2026112170_vocabulary_en 2026112200_wording_modules_en 2026112590_search_bar_left 2026112595_search_tab_off 2026120220_install_leftover_words_en 2026120231_install_sentence_case_member_2
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_create_profile' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_view_profile' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_view_profile_closed' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_edit_profile' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_delete_profile' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_profile_info' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_profile_friends' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_friend_requests' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_profile_favorites' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_profile_subscriptions' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_profile_relations' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_profile_comments' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_home' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_active' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_online' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_search' AND `cover` = '1';
UPDATE `sys_objects_page` SET `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = 'bar_left' ORDER BY `id` LIMIT 1) AS `ref`) WHERE `object` = 'bx_workspaces_search' AND `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = '1_column' ORDER BY `id` LIMIT 1) AS `ref`);
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_workspaces_administration' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_workspaces_search' AND `module` = 'bx_workspaces' AND `title_system` = '' AND `title` = '_bx_workspaces_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:13:\"bx_workspaces\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_workspaces_search' AND `module` = 'bx_workspaces' AND `title_system` = '' AND `title` = '_bx_workspaces_page_block_title_search_results_cmts' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:18:\"bx_workspaces_cmts\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_menu_items` SET `info` = '_bx_workspaces_menu_item_info_create_profile' WHERE `set_name` = 'sys_add_profile_links' AND `module` = 'bx_workspaces' AND `name` = 'create-workspaces-profile' AND `info` = '';
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_workspaces_submenu' AND `module` = 'bx_workspaces' AND `name` = 'workspaces-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `icon` = 'users' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'bx_workspaces' AND `name` = 'notifications-friend-requests' AND `icon` = 'users col-blue3';
UPDATE `sys_menu_items` SET `order` = '19' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'bx_workspaces' AND `name` = 'notifications-friend-requests' AND `order` = '9999';
UPDATE `sys_menu_items` SET `icon` = 'sync' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'bx_workspaces' AND `name` = 'notifications-relation-requests' AND `icon` = 'sync col-blue3';
UPDATE `sys_menu_items` SET `order` = '20' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'bx_workspaces' AND `name` = 'notifications-relation-requests' AND `order` = '10000';
UPDATE `sys_menu_items` SET `icon` = 'users' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_workspaces' AND `name` = 'profile-stats-friend-requests' AND `icon` = 'users col-blue3';
UPDATE `sys_menu_items` SET `icon` = 'users' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_workspaces' AND `name` = 'profile-stats-manage-profiles' AND `icon` = 'users col-blue3';
UPDATE `sys_menu_items` SET `icon` = 'star' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_workspaces' AND `name` = 'profile-stats-favorite-workspaces' AND `icon` = 'star col-blue3';
UPDATE `sys_menu_items` SET `icon` = 'rss' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_workspaces' AND `name` = 'profile-stats-subscriptions' AND `icon` = 'rss col-blue3';
UPDATE `sys_menu_items` SET `icon` = 'rss' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_workspaces' AND `name` = 'profile-stats-subscribed-me' AND `icon` = 'rss col-blue3';
UPDATE `sys_menu_items` SET `icon` = 'sync' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_workspaces' AND `name` = 'profile-stats-relations' AND `icon` = 'sync col-blue3';
UPDATE `sys_menu_items` SET `icon` = 'sync' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_workspaces' AND `name` = 'profile-stats-related-me' AND `icon` = 'sync col-blue3';
UPDATE `sys_menu_items` SET `icon` = 'users' WHERE `set_name` = 'sys_profile_followings' AND `module` = 'bx_workspaces' AND `name` = 'workspaces' AND `icon` = 'users col-blue3';
