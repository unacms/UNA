-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_polls 2026110990_rc4_polls_version 2026111206_empty_title_en 2026111207_empty_title_ru 2026111209_search_form_filter 2026112079_english_grammar_en 2026112180_wording_system_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120232_install_sentence_case_member_3
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_polls_view_entry' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `config_api` = '{\"use_as_filter\":true}' WHERE `object` = 'bx_polls_search' AND `module` = 'bx_polls' AND `title_system` = '' AND `title` = '_bx_polls_page_block_title_search_form' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:8:\"get_form\";s:6:\"params\";a:1:{i:0;a:1:{s:6:\"object\";s:8:\"bx_polls\";}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `config_api` = '';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_polls_search' AND `module` = 'bx_polls' AND `title_system` = '' AND `title` = '_bx_polls_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:3:{s:6:\"module\";s:8:\"bx_polls\";s:6:\"method\";s:27:\"get_results_search_extended\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:8:\"bx_polls\";s:10:\"show_empty\";b:1;}}}' AND `cell_id` = '1';
UPDATE `sys_menu_items` SET `order` = '22' WHERE `set_name` = 'sys_site' AND `module` = 'bx_polls' AND `name` = 'polls-home' AND `order` = '21';
UPDATE `sys_menu_items` SET `order` = '19' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_polls' AND `name` = 'polls-home' AND `order` = '18';
UPDATE `sys_menu_items` SET `order` = '13' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_polls' AND `name` = 'create-poll' AND `order` = '12';
UPDATE `sys_menu_items` SET `icon` = 'list-plus' WHERE `set_name` = 'bx_polls_my' AND `module` = 'bx_polls' AND `name` = 'create-poll' AND `icon` = 'plus' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_polls_submenu' AND `module` = 'bx_polls' AND `name` = 'polls-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `active_api` = '0' WHERE `set_name` = 'bx_polls_submenu' AND `module` = 'bx_polls' AND `name` = 'polls-search' AND `active_api` = '1';
UPDATE `sys_menu_items` SET `order` = '32' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_polls' AND `name` = 'profile-stats-my-polls' AND `order` = '31';
UPDATE `sys_menu_items` SET `order` = '24' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_polls' AND `name` = 'polls-administration' AND `order` = '23';
