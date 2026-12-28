-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026110900_apps_menu_messages 2026110901_apps_menu_messages_en 2026110990_rc4_convos_version 2026111911_email_layout_en 2026112079_english_grammar_en 2026112170_vocabulary_en 2026112715_module_title_key_en 2026120220_install_leftover_words_en 2026120230_install_sentence_case_member_1
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'sys_apps_menu' AND `module` = 'bx_convos' AND `name` = 'convos-messages' AND `active_api` = '0';
