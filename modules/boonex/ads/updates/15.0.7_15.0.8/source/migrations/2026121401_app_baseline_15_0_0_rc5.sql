-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_ads 2026110990_rc4_ads_version 2026111206_empty_title_en 2026111207_empty_title_ru 2026111209_search_form_filter 2026111911_email_layout_en 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112180_wording_system_en 2026112200_wording_modules_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120232_install_sentence_case_member_3
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_ads_view_entry' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `config_api` = '{\"use_as_filter\":true}' WHERE `object` = 'bx_ads_search' AND `module` = 'bx_ads' AND `title_system` = '' AND `title` = '_bx_ads_page_block_title_search_form' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:8:\"get_form\";s:6:\"params\";a:1:{i:0;a:1:{s:6:\"object\";s:6:\"bx_ads\";}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `config_api` = '';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_ads_search' AND `module` = 'bx_ads' AND `title_system` = '' AND `title` = '_bx_ads_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:6:\"bx_ads\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_menu_items` SET `icon` = 'tag-plus' WHERE `set_name` = 'bx_ads_my' AND `module` = 'bx_ads' AND `name` = 'create-ad' AND `icon` = 'plus' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_ads_submenu' AND `module` = 'bx_ads' AND `name` = 'ads-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `active_api` = '0' WHERE `set_name` = 'bx_ads_submenu' AND `module` = 'bx_ads' AND `name` = 'ads-search' AND `active_api` = '1';
UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'bx_ads_view_actions' AND `module` = 'bx_ads' AND `name` = 'view' AND `active_api` = '0';
