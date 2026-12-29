-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110931_rc4_snipcart_en 2026110990_rc4_snipcart_version 2026112079_english_grammar_en 2026112093_menu_title_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120220_install_leftover_words_en 2026120233_install_sentence_case_member_4
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_create_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_edit_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_delete_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_view_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_view_entry_comments' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_popular' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_updated' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_author' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_context' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_home' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_search' AND `cover` = '1';
UPDATE `sys_objects_page` SET `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = 'bar_left' ORDER BY `id` LIMIT 1) AS `ref`) WHERE `object` = 'bx_snipcart_search' AND `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = '1_column' ORDER BY `id` LIMIT 1) AS `ref`);
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_administration' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_snipcart_settings' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_snipcart_search' AND `module` = 'bx_snipcart' AND `title_system` = '' AND `title` = '_bx_snipcart_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:11:\"bx_snipcart\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_snipcart_search' AND `module` = 'bx_snipcart' AND `title_system` = '' AND `title` = '_bx_snipcart_page_block_title_search_results_cmts' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:16:\"bx_snipcart_cmts\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_menu_items` SET `order` = '27' WHERE `set_name` = 'sys_site' AND `module` = 'bx_snipcart' AND `name` = 'snipcart-home' AND `order` = '26';
UPDATE `sys_menu_items` SET `order` = '23' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_snipcart' AND `name` = 'snipcart-home' AND `order` = '22';
UPDATE `sys_menu_items` SET `order` = '17' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_snipcart' AND `name` = 'create-snipcart-entry' AND `order` = '16';
UPDATE `sys_menu_items` SET `icon` = 'shopping-cart-plus' WHERE `set_name` = 'bx_snipcart_my' AND `module` = 'bx_snipcart' AND `name` = 'create-snipcart-entry' AND `icon` = 'plus' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_snipcart_submenu' AND `module` = 'bx_snipcart' AND `name` = 'snipcart-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `order` = '36' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_snipcart' AND `name` = 'profile-stats-my-snipcart' AND `order` = '35';
UPDATE `sys_menu_items` SET `order` = '28' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_snipcart' AND `name` = 'snipcart-administration' AND `order` = '27';
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_snipcart', '_bx_snipcart', '46', '1', 'BxSnipcartSearchResult', 'modules/boonex/snipcart/classes/BxSnipcartSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_snipcart' AND `Title` = '_bx_snipcart' AND `Order` = '46' AND `GlobalSearch` = '1' AND `ClassName` = 'BxSnipcartSearchResult' AND `ClassPath` = 'modules/boonex/snipcart/classes/BxSnipcartSearchResult.php');
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_snipcart_cmts', '_bx_snipcart_cmts', '47', '1', 'BxSnipcartCmtsSearchResult', 'modules/boonex/snipcart/classes/BxSnipcartCmtsSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_snipcart_cmts' AND `Title` = '_bx_snipcart_cmts' AND `Order` = '47' AND `GlobalSearch` = '1' AND `ClassName` = 'BxSnipcartCmtsSearchResult' AND `ClassPath` = 'modules/boonex/snipcart/classes/BxSnipcartCmtsSearchResult.php');
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_snipcart_cmts' AND `Title` = '_bx_snipcart_cmts' AND `Order` = '42' AND `GlobalSearch` = '1' AND `ClassName` = 'BxSnipcartCmtsSearchResult' AND `ClassPath` = 'modules/boonex/snipcart/classes/BxSnipcartCmtsSearchResult.php' LIMIT 1;
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_snipcart' AND `Title` = '_bx_snipcart' AND `Order` = '41' AND `GlobalSearch` = '1' AND `ClassName` = 'BxSnipcartSearchResult' AND `ClassPath` = 'modules/boonex/snipcart/classes/BxSnipcartSearchResult.php' LIMIT 1;
