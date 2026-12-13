-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026111206_empty_title_en 2026111207_empty_title_ru 2026112079_english_grammar_en 2026112180_wording_system_en 2026112200_wording_modules_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120232_install_sentence_case_member_3
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_create_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_edit_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_delete_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_view_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_view_entry_comments' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_popular' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_top' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_updated' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_author' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_favorites' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_context' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_home' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_search' AND `cover` = '1';
UPDATE `sys_objects_page` SET `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = 'bar_left' ORDER BY `id` LIMIT 1) AS `ref`) WHERE `object` = 'bx_reviews_search' AND `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = '1_column' ORDER BY `id` LIMIT 1) AS `ref`);
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reviews_administration' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_reviews_search' AND `module` = 'bx_reviews' AND `title_system` = '' AND `title` = '_bx_reviews_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:10:\"bx_reviews\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_reviews_search' AND `module` = 'bx_reviews' AND `title_system` = '' AND `title` = '_bx_reviews_page_block_title_search_results_cmts' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:15:\"bx_reviews_cmts\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_menu_items` SET `order` = '25' WHERE `set_name` = 'sys_site' AND `module` = 'bx_reviews' AND `name` = 'reviews-home' AND `order` = '24';
UPDATE `sys_menu_items` SET `order` = '21' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_reviews' AND `name` = 'reviews-home' AND `order` = '20';
UPDATE `sys_menu_items` SET `order` = '15' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_reviews' AND `name` = 'create-review' AND `order` = '14';
UPDATE `sys_menu_items` SET `icon` = 'star-plus' WHERE `set_name` = 'bx_reviews_my' AND `module` = 'bx_reviews' AND `name` = 'create-review' AND `icon` = 'plus' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_reviews_submenu' AND `module` = 'bx_reviews' AND `name` = 'reviews-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `order` = '34' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_reviews' AND `name` = 'profile-stats-my-reviews' AND `order` = '33';
UPDATE `sys_menu_items` SET `order` = '26' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_reviews' AND `name` = 'reviews-administration' AND `order` = '25';
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_reviews', '_bx_reviews', '41', '1', 'BxReviewsSearchResult', 'modules/boonex/reviews/classes/BxReviewsSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_reviews' AND `Title` = '_bx_reviews' AND `Order` = '41' AND `GlobalSearch` = '1' AND `ClassName` = 'BxReviewsSearchResult' AND `ClassPath` = 'modules/boonex/reviews/classes/BxReviewsSearchResult.php');
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_reviews_products', '_bx_reviews_products', '42', '1', 'BxReviewsProductsSearchResult', 'modules/boonex/reviews/classes/BxReviewsSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_reviews_products' AND `Title` = '_bx_reviews_products' AND `Order` = '42' AND `GlobalSearch` = '1' AND `ClassName` = 'BxReviewsProductsSearchResult' AND `ClassPath` = 'modules/boonex/reviews/classes/BxReviewsSearchResult.php');
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_reviews_cmts', '_bx_reviews_cmts', '43', '1', 'BxReviewsCmtsSearchResult', 'modules/boonex/reviews/classes/BxReviewsCmtsSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_reviews_cmts' AND `Title` = '_bx_reviews_cmts' AND `Order` = '43' AND `GlobalSearch` = '1' AND `ClassName` = 'BxReviewsCmtsSearchResult' AND `ClassPath` = 'modules/boonex/reviews/classes/BxReviewsCmtsSearchResult.php');
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_reviews_cmts' AND `Title` = '_bx_reviews_cmts' AND `Order` = '38' AND `GlobalSearch` = '1' AND `ClassName` = 'BxReviewsCmtsSearchResult' AND `ClassPath` = 'modules/boonex/reviews/classes/BxReviewsCmtsSearchResult.php' LIMIT 1;
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_reviews_products' AND `Title` = '_bx_reviews_products' AND `Order` = '37' AND `GlobalSearch` = '1' AND `ClassName` = 'BxReviewsProductsSearchResult' AND `ClassPath` = 'modules/boonex/reviews/classes/BxReviewsSearchResult.php' LIMIT 1;
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_reviews' AND `Title` = '_bx_reviews' AND `Order` = '36' AND `GlobalSearch` = '1' AND `ClassName` = 'BxReviewsSearchResult' AND `ClassPath` = 'modules/boonex/reviews/classes/BxReviewsSearchResult.php' LIMIT 1;
