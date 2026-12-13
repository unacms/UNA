-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_ads 2026110990_rc4_ads_version 2026111206_empty_title_en 2026111207_empty_title_ru 2026111209_search_form_filter 2026111911_email_layout_en 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112180_wording_system_en 2026112200_wording_modules_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120232_install_sentence_case_member_3
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_create_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_edit_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_edit_entry_budget' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_delete_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_view_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_view_entry_comments' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_view_entry_promotion' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_popular' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_updated' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_categories' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_author' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_favorites' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_context' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_home' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_search' AND `cover` = '1';
UPDATE `sys_objects_page` SET `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = 'bar_left' ORDER BY `id` LIMIT 1) AS `ref`) WHERE `object` = 'bx_ads_search' AND `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = '1_column' ORDER BY `id` LIMIT 1) AS `ref`);
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_administration' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_sources' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_licenses' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_licenses_administration' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_offers' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_offers_all' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_ads_search' AND `module` = 'bx_ads' AND `title_system` = '' AND `title` = '_bx_ads_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:6:\"bx_ads\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_ads_search' AND `module` = 'bx_ads' AND `title_system` = '' AND `title` = '_bx_ads_page_block_title_search_results_cmts' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:11:\"bx_ads_cmts\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_menu_items` SET `icon` = 'tag-plus' WHERE `set_name` = 'bx_ads_my' AND `module` = 'bx_ads' AND `name` = 'create-ad' AND `icon` = 'plus' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_ads_submenu' AND `module` = 'bx_ads' AND `name` = 'ads-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `order` = '7' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'bx_ads' AND `name` = 'notifications-ads-offers' AND `order` = '9999';
