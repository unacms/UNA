-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_files 2026110990_rc4_files_version 2026111206_empty_title_en 2026111207_empty_title_ru 2026111209_search_form_filter 2026111600_homepage_menu_apps 2026112079_english_grammar_en 2026112581_add_icon 2026112590_search_bar_left 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120232_install_sentence_case_member_3
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_create_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_edit_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_delete_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_view_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_view_entry_comments' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_popular' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_top' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_updated' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_author' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_favorites' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_context' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_home' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_search' AND `cover` = '1';
UPDATE `sys_objects_page` SET `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = 'bar_left' ORDER BY `id` LIMIT 1) AS `ref`) WHERE `object` = 'bx_files_search' AND `layout_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_pages_layouts` WHERE `name` = '1_column' ORDER BY `id` LIMIT 1) AS `ref`);
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_files_administration' AND `cover` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_files_search' AND `module` = 'bx_files' AND `title_system` = '' AND `title` = '_bx_files_page_block_title_search_results' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:8:\"bx_files\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_pages_blocks` SET `cell_id` = '2' WHERE `object` = 'bx_files_search' AND `module` = 'bx_files' AND `title_system` = '' AND `title` = '_bx_files_page_block_title_search_results_cmts' AND `type` = 'service' AND `content` = 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_results\";s:6:\"params\";a:1:{i:0;a:2:{s:6:\"object\";s:13:\"bx_files_cmts\";s:10:\"show_empty\";b:1;}}s:5:\"class\";s:27:\"TemplSearchExtendedServices\";}' AND `cell_id` = '1';
UPDATE `sys_menu_items` SET `icon` = 'file-plus' WHERE `set_name` = 'bx_files_my' AND `module` = 'bx_files' AND `name` = 'create-file' AND `icon` = 'plus' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_files_submenu' AND `module` = 'bx_files' AND `name` = 'files-search' AND `active` = '1';
