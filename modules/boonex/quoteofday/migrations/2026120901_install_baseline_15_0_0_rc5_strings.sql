-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026112200_wording_modules_en 2026120233_install_sentence_case_member_4
-- 15.0.0-RC4 to 15.0.0-RC5: the .sql migrations that change strings or modules, which install SQL does not show, as they were.

-- 2026120233_install_sentence_case_member_4
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Quotes list' WHERE `k`.`Key` IN ('_bx_quoteofday_lmi_cpt_quotes') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Quotes List';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Mark as today quote' WHERE `k`.`Key` IN ('_bx_quoteofday_grid_action_title_adm_publish') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Mark as Today Quote';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Item set as today quote' WHERE `k`.`Key` IN ('_bx_quoteofday_grid_action_title_adm_publish_text') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Item set as Today Quote';

