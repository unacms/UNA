-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026111206_empty_title_en 2026111207_empty_title_ru 2026111209_search_form_filter 2026112079_english_grammar_en 2026112195_lucide_icon_names 2026112201_sentence_case_member_en 2026112202_sentence_case_studio_en 2026112331_home_empty_categories 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120230_install_sentence_case_member_1 2026120700_enable_browse_home_gallery_canvas 2026120701_app_card_meta
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_videos_view_entry' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `config_api` = '{\"use_as_filter\":true}' WHERE `object` = 'bx_videos_search' AND `module` = 'bx_videos' AND `title_system` = '' AND `title` = '_bx_videos_page_block_title_search_form' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:8:\"get_form\";s:6:\"params\";a:1:{i:0;a:1:{s:6:\"object\";s:9:\"bx_videos\";}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `config_api` = '';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_videos_search' AND `module` = 'bx_videos' AND `title_system` = '' AND `title` = '_bx_videos_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:9:\"bx_videos\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_pages_blocks` SET `active_api` = '1' WHERE `object` = 'bx_videos_home' AND `module` = 'bx_videos' AND `title_system` = '' AND `title` = '_bx_videos_page_block_title_recent_entries_view_extended' AND `type` = 'service' AND `content` = 'a:3:{s:6:\"module\";s:9:\"bx_videos\";s:6:\"method\";s:13:\"browse_public\";s:6:\"params\";a:1:{i:0;s:7:\"gallery\";}}' AND `active_api` = '0';
UPDATE `sys_menu_items` SET `order` = '31' WHERE `set_name` = 'sys_site' AND `module` = 'bx_videos' AND `name` = 'videos-home' AND `order` = '30';
UPDATE `sys_menu_items` SET `order` = '26' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_videos' AND `name` = 'videos-home' AND `order` = '25';
UPDATE `sys_menu_items` SET `order` = '23' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_videos' AND `name` = 'create-video' AND `order` = '22';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_videos_view' AND `module` = 'bx_videos' AND `name` = 'edit-video' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_videos_view' AND `module` = 'bx_videos' AND `name` = 'delete-video' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'clapperboard' WHERE `set_name` = 'bx_videos_my' AND `module` = 'bx_videos' AND `name` = 'create-video' AND `icon` = 'plus';
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_videos_submenu' AND `module` = 'bx_videos' AND `name` = 'videos-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `active_api` = '0' WHERE `set_name` = 'bx_videos_submenu' AND `module` = 'bx_videos' AND `name` = 'videos-search' AND `active_api` = '1';
UPDATE `sys_menu_items` SET `order` = '2' WHERE `set_name` = 'bx_videos_snippet_meta' AND `module` = 'bx_videos' AND `name` = 'date' AND `order` = '1';
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_videos_snippet_meta' AND `module` = 'bx_videos' AND `name` = 'rating' AND `active` = '1';
UPDATE `sys_menu_items` SET `active_api` = '0' WHERE `set_name` = 'bx_videos_snippet_meta' AND `module` = 'bx_videos' AND `name` = 'rating' AND `active_api` = '1';
UPDATE `sys_menu_items` SET `order` = '3' WHERE `set_name` = 'bx_videos_snippet_meta' AND `module` = 'bx_videos' AND `name` = 'rating' AND `order` = '2';
UPDATE `sys_menu_items` SET `order` = '1' WHERE `set_name` = 'bx_videos_snippet_meta' AND `module` = 'bx_videos' AND `name` = 'author' AND `order` = '3';
UPDATE `sys_menu_items` SET `active_api` = '0' WHERE `set_name` = 'bx_videos_snippet_meta' AND `module` = 'bx_videos' AND `name` = 'views' AND `active_api` = '1';
UPDATE `sys_menu_items` SET `order` = '43' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_videos' AND `name` = 'profile-stats-my-videos' AND `order` = '42';
UPDATE `sys_menu_items` SET `order` = '33' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_videos' AND `name` = 'videos-administration' AND `order` = '32';
DELETE FROM `sys_pages_blocks` WHERE `object` = 'bx_videos_home' AND `module` = 'bx_videos' AND `title_system` = '' AND `title` = '_bx_videos_page_block_title_recent_entries_view_extended' AND `type` = 'service' AND `content` = 'a:3:{s:6:\"module\";s:9:\"bx_videos\";s:6:\"method\";s:13:\"browse_public\";s:6:\"params\";a:1:{i:0;s:8:\"extended\";}}';
