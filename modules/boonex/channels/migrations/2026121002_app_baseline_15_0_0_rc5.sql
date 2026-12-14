-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026111122_empty_state_en 2026111123_empty_state_ru 2026111209_search_form_filter 2026111852_card_view_en 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120231_install_sentence_case_member_2
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_channels_view_profile' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `config_api` = '{\"use_as_filter\":true}' WHERE `object` = 'bx_channels_search' AND `module` = 'bx_channels' AND `title_system` = '' AND `title` = '_bx_channels_page_block_title_search_form' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:8:\"get_form\";s:6:\"params\";a:1:{i:0;a:1:{s:6:\"object\";s:11:\"bx_channels\";}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `config_api` = '';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_channels_search' AND `module` = 'bx_channels' AND `title_system` = '' AND `title` = '_bx_channels_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:11:\"bx_channels\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_channels_submenu' AND `module` = 'bx_channels' AND `name` = 'channels-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `active_api` = '0' WHERE `set_name` = 'bx_channels_submenu' AND `module` = 'bx_channels' AND `name` = 'channels-search' AND `active_api` = '1';
