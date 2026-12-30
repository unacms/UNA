-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110990_rc4_stream_version 2026112079_english_grammar_en 2026112200_wording_modules_en 2026112710_module_title_en 2026120210_install_option_captions_en 2026120232_install_sentence_case_member_3
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stream_create_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stream_edit_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stream_delete_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stream_view_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stream_broadcast' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stream_view_entry_comments' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stream_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stream_administration' AND `cover` = '1';
UPDATE `sys_menu_items` SET `order` = '20' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_stream' AND `name` = 'create-stream' AND `order` = '19';
UPDATE `sys_menu_items` SET `order` = '40' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_stream' AND `name` = 'profile-stats-manage-streams' AND `order` = '39';
UPDATE `sys_menu_items` SET `order` = '31' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_stream' AND `name` = 'streams-administration' AND `order` = '30';
