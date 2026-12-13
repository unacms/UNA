-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026110990_rc4_albums_version 2026111206_empty_title_en 2026111207_empty_title_ru 2026111209_search_form_filter 2026111600_homepage_menu_apps 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112195_lucide_icon_names 2026112200_wording_modules_en 2026112201_sentence_case_member_en 2026112202_sentence_case_studio_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120230_install_sentence_case_member_1 2026121145_install_title_field_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_pages_blocks` SET `cell_id` = '1' WHERE `object` = 'bx_albums_search' AND `module` = 'bx_albums' AND `title_system` = '' AND `title` = '_bx_albums_page_block_title_search_form' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:8:\"get_form\";s:6:\"params\";a:1:{i:0;a:1:{s:6:\"object\";s:9:\"bx_albums\";}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '2';
UPDATE `sys_pages_blocks` SET `config_api` = '{\"use_as_filter\":true}' WHERE `object` = 'bx_albums_search' AND `module` = 'bx_albums' AND `title_system` = '' AND `title` = '_bx_albums_page_block_title_search_form' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:8:\"get_form\";s:6:\"params\";a:1:{i:0;a:1:{s:6:\"object\";s:9:\"bx_albums\";}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `config_api` = '';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_albums_search' AND `module` = 'bx_albums' AND `title_system` = '' AND `title` = '_bx_albums_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:9:\"bx_albums\";s:10:\"show_empty\";b:0;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_site' AND `module` = 'bx_albums' AND `name` = 'albums-home' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_albums' AND `name` = 'create-album' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_albums_view' AND `module` = 'bx_albums' AND `name` = 'edit-album' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_albums_view' AND `module` = 'bx_albums' AND `name` = 'delete-album' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'triangle-exclamation-point' WHERE `set_name` = 'bx_albums_view_actions' AND `module` = 'bx_albums' AND `name` = 'notes' AND `icon` = 'exclamation-triangle';
UPDATE `sys_menu_items` SET `icon` = 'rotate-ccw-clock' WHERE `set_name` = 'bx_albums_view_actions' AND `module` = 'bx_albums' AND `name` = 'audit' AND `icon` = 'history';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_albums_view_actions' AND `module` = 'bx_albums' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_albums_view_media' AND `module` = 'bx_albums' AND `name` = 'edit-album' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'pencil-line' WHERE `set_name` = 'bx_albums_view_media' AND `module` = 'bx_albums' AND `name` = 'edit-image' AND `icon` = 'pencil-alt';
UPDATE `sys_menu_items` SET `icon` = 'x' WHERE `set_name` = 'bx_albums_view_media' AND `module` = 'bx_albums' AND `name` = 'delete-image' AND `icon` = 'remove';
UPDATE `sys_menu_items` SET `icon` = 'repeat' WHERE `set_name` = 'bx_albums_view_media' AND `module` = 'bx_albums' AND `name` = 'move-image' AND `icon` = 'exchange-alt';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_albums_view_actions_media' AND `module` = 'bx_albums' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'ellipsis-vertical' WHERE `set_name` = 'bx_albums_view_actions_media_unit' AND `module` = 'bx_albums' AND `name` = 'more-auto' AND `icon` = 'ellipsis-v';
UPDATE `sys_menu_items` SET `icon` = 'layers-plus' WHERE `set_name` = 'bx_albums_my' AND `module` = 'bx_albums' AND `name` = 'create-album' AND `icon` = 'plus';
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_albums_submenu' AND `module` = 'bx_albums' AND `name` = 'albums-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `active_api` = '0' WHERE `set_name` = 'bx_albums_submenu' AND `module` = 'bx_albums' AND `name` = 'albums-search' AND `active_api` = '1';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_albums' AND `name` = 'profile-stats-my-albums' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `icon` = 'image' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_albums' AND `name` = 'albums-home' AND `icon` = 'far image';
UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_albums' AND `name` = 'albums-home' AND `active_api` = '0';
