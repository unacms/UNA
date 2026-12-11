-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026112079_english_grammar_en 2026112170_vocabulary_en 2026112200_wording_modules_en 2026120233_install_sentence_case_member_4
-- 15.0.0-RC4 to 15.0.0-RC5: the .sql migrations that change strings or modules, which install SQL does not show, as they were.

-- 2026120233_install_sentence_case_member_4
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Add more' WHERE `k`.`Key` IN ('_bx_feedback_form_question_input_answers_add') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Add More';

