-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026112710_module_title_en 2026120233_install_sentence_case_member_4
-- 15.0.0-RC4 to 15.0.0-RC5: the .sql migrations that change strings or modules, which install SQL does not show, as they were.

-- 2026120233_install_sentence_case_member_4
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Help item details' WHERE `k`.`Key` IN ('_bx_help_tours_cpt_tour_item_details') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Help Item Details';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Help title' WHERE `k`.`Key` IN ('_bx_help_tours_grid_col_title') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Help Title';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Help box title' WHERE `k`.`Key` IN ('_bx_help_tours_form_field_title') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Help Box Title';

