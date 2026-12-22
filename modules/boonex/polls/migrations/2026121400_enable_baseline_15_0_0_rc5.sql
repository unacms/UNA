-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_polls 2026110990_rc4_polls_version 2026111206_empty_title_en 2026111207_empty_title_ru 2026111209_search_form_filter 2026112079_english_grammar_en 2026112180_wording_system_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120232_install_sentence_case_member_3
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_create_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_edit_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_delete_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_view_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_view_entry_comments' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_popular' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_top' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_updated' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_author' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_favorites' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_context' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_home' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_search' AND `cover` = '1';
UPDATE `sys_objects_page` SET `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = 'bar_left' ORDER BY `id` LIMIT 1) AS `ref`) WHERE `object` = 'bx_polls_search' AND `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = '1_column' ORDER BY `id` LIMIT 1) AS `ref`);
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_administration' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_polls_search' AND `module` = 'bx_polls' AND `title_system` = '' AND `title` = '_bx_polls_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:3:{s:6:\"module\";s:8:\"bx_polls\";s:6:\"method\";s:27:\"get_results_search_extended\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:8:\"bx_polls\";s:10:\"show_empty\";b:1;}}}' AND `cell_id` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_polls_search' AND `module` = 'bx_polls' AND `title_system` = '' AND `title` = '_bx_polls_page_block_title_search_results_cmts' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:13:\"bx_polls_cmts\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_menu_items` SET `order` = '22' WHERE `set_name` = 'sys_site' AND `module` = 'bx_polls' AND `name` = 'polls-home' AND `order` = '21';
UPDATE `sys_menu_items` SET `order` = '19' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_polls' AND `name` = 'polls-home' AND `order` = '18';
UPDATE `sys_menu_items` SET `order` = '13' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_polls' AND `name` = 'create-poll' AND `order` = '12';
UPDATE `sys_menu_items` SET `icon` = 'list-plus' WHERE `set_name` = 'bx_polls_my' AND `module` = 'bx_polls' AND `name` = 'create-poll' AND `icon` = 'plus' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_polls_submenu' AND `module` = 'bx_polls' AND `name` = 'polls-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `order` = '32' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_polls' AND `name` = 'profile-stats-my-polls' AND `order` = '31';
UPDATE `sys_menu_items` SET `order` = '24' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_polls' AND `name` = 'polls-administration' AND `order` = '23';
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_polls', '_bx_polls', '35', '1', 'BxPollsSearchResult', 'modules/boonex/polls/classes/BxPollsSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_polls' AND `Title` = '_bx_polls' AND `Order` = '35' AND `GlobalSearch` = '1' AND `ClassName` = 'BxPollsSearchResult' AND `ClassPath` = 'modules/boonex/polls/classes/BxPollsSearchResult.php');
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_polls_cmts', '_bx_polls_cmts', '36', '1', 'BxPollsCmtsSearchResult', 'modules/boonex/polls/classes/BxPollsCmtsSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_polls_cmts' AND `Title` = '_bx_polls_cmts' AND `Order` = '36' AND `GlobalSearch` = '1' AND `ClassName` = 'BxPollsCmtsSearchResult' AND `ClassPath` = 'modules/boonex/polls/classes/BxPollsCmtsSearchResult.php');
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_polls_cmts' AND `Title` = '_bx_polls_cmts' AND `Order` = '31' AND `GlobalSearch` = '1' AND `ClassName` = 'BxPollsCmtsSearchResult' AND `ClassPath` = 'modules/boonex/polls/classes/BxPollsCmtsSearchResult.php' LIMIT 1;
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_polls' AND `Title` = '_bx_polls' AND `Order` = '30' AND `GlobalSearch` = '1' AND `ClassName` = 'BxPollsSearchResult' AND `ClassPath` = 'modules/boonex/polls/classes/BxPollsSearchResult.php' LIMIT 1;
