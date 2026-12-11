-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026111911_email_layout_en 2026112079_english_grammar_en 2026120233_install_sentence_case_member_4 2026120330_enable_site_menu_contact 2026120331_app_site_menu_contact 2026120430_enable_footer_contact_order 2026120431_app_footer_contact
-- 15.0.0-RC4 to 15.0.0-RC5: the .sql migrations that change strings or modules, which install SQL does not show, as they were.

-- 2026120233_install_sentence_case_member_4
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Your name' WHERE `k`.`Key` IN ('_bx_contact_form_contact_input_name') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Your Name';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Security image' WHERE `k`.`Key` IN ('_bx_contact_form_contact_input_captcha') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Security Image';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Contact us' WHERE `k`.`Key` IN ('_bx_contact_page_title_contact', '_bx_contact_page_block_title_form') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Contact Us';

