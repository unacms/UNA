-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_acl 2026110990_rc4_acl_version 2026111898_settings_profile_section 2026111911_email_layout_en 2026112010_neutral_menu_icons 2026112170_vocabulary_en 2026112200_wording_modules_en 2026112715_module_title_key_en 2026120220_install_leftover_words_en 2026120233_install_sentence_case_member_4
-- 15.0.0-RC4 to 15.0.0-RC5: the .sql migrations that change strings or modules, which install SQL does not show, as they were.

-- 2026120233_install_sentence_case_member_4
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Add pricing plan' WHERE `k`.`Key` IN ('_bx_acl_popup_title_price_add') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Add Pricing Plan';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Edit pricing plan' WHERE `k`.`Key` IN ('_bx_acl_popup_title_price_edit') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Edit Pricing Plan';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = '''{0}'' membership level actions' WHERE `k`.`Key` IN ('_bx_acl_txt_x_actions') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = '''{0}'' Membership Level Actions';

