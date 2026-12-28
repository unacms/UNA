-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026110900_apps_menu_messages 2026110901_apps_menu_messages_en 2026110990_rc4_convos_version 2026111911_email_layout_en 2026112079_english_grammar_en 2026112170_vocabulary_en 2026112715_module_title_key_en 2026120220_install_leftover_words_en 2026120230_install_sentence_case_member_1
-- 15.0.0-RC4 to 15.0.0-RC5: the .sql migrations that change strings or modules, which install SQL does not show, as they were.

-- 2026120230_install_sentence_case_member_1
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Group message' WHERE `k`.`Key` IN ('_bx_cnv_menu_item_title_message_group') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Group Message';

