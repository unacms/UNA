-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_shopify 2026110990_rc4_shopify_version 2026112079_english_grammar_en 2026112093_menu_title_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120220_install_leftover_words_en 2026120233_install_sentence_case_member_4
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_create_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_edit_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_delete_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_view_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_view_entry_comments' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_popular' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_updated' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_author' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_context' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_home' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_search' AND `cover` = '1';
UPDATE `sys_objects_page` SET `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = 'bar_left' ORDER BY `id` LIMIT 1) AS `ref`) WHERE `object` = 'bx_shopify_search' AND `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = '1_column' ORDER BY `id` LIMIT 1) AS `ref`);
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_administration' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_shopify_settings' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_shopify_search' AND `module` = 'bx_shopify' AND `title_system` = '' AND `title` = '_bx_shopify_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:3:{s:6:\"module\";s:10:\"bx_shopify\";s:6:\"method\";s:27:\"get_results_search_extended\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:10:\"bx_shopify\";s:10:\"show_empty\";b:1;}}}' AND `cell_id` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_shopify_search' AND `module` = 'bx_shopify' AND `title_system` = '' AND `title` = '_bx_shopify_page_block_title_search_results_cmts' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:15:\"bx_shopify_cmts\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_menu_items` SET `order` = '26' WHERE `set_name` = 'sys_site' AND `module` = 'bx_shopify' AND `name` = 'shopify-home' AND `order` = '25';
UPDATE `sys_menu_items` SET `order` = '22' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_shopify' AND `name` = 'shopify-home' AND `order` = '21';
UPDATE `sys_menu_items` SET `order` = '16' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_shopify' AND `name` = 'create-shopify-entry' AND `order` = '15';
UPDATE `sys_menu_items` SET `icon` = 'shopping-cart-plus' WHERE `set_name` = 'bx_shopify_my' AND `module` = 'bx_shopify' AND `name` = 'create-shopify-entry' AND `icon` = 'plus' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_shopify_submenu' AND `module` = 'bx_shopify' AND `name` = 'shopify-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `order` = '35' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_shopify' AND `name` = 'profile-stats-my-shopify' AND `order` = '34';
UPDATE `sys_menu_items` SET `order` = '27' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_shopify' AND `name` = 'shopify-administration' AND `order` = '26';
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_shopify', '_bx_shopify', '44', '1', 'BxShopifySearchResult', 'modules/boonex/shopify/classes/BxShopifySearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_shopify' AND `Title` = '_bx_shopify' AND `Order` = '44' AND `GlobalSearch` = '1' AND `ClassName` = 'BxShopifySearchResult' AND `ClassPath` = 'modules/boonex/shopify/classes/BxShopifySearchResult.php');
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_shopify_cmts', '_bx_shopify_cmts', '45', '1', 'BxShopifyCmtsSearchResult', 'modules/boonex/shopify/classes/BxShopifyCmtsSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_shopify_cmts' AND `Title` = '_bx_shopify_cmts' AND `Order` = '45' AND `GlobalSearch` = '1' AND `ClassName` = 'BxShopifyCmtsSearchResult' AND `ClassPath` = 'modules/boonex/shopify/classes/BxShopifyCmtsSearchResult.php');
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_shopify_cmts' AND `Title` = '_bx_shopify_cmts' AND `Order` = '40' AND `GlobalSearch` = '1' AND `ClassName` = 'BxShopifyCmtsSearchResult' AND `ClassPath` = 'modules/boonex/shopify/classes/BxShopifyCmtsSearchResult.php' LIMIT 1;
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_shopify' AND `Title` = '_bx_shopify' AND `Order` = '39' AND `GlobalSearch` = '1' AND `ClassName` = 'BxShopifySearchResult' AND `ClassPath` = 'modules/boonex/shopify/classes/BxShopifySearchResult.php' LIMIT 1;
