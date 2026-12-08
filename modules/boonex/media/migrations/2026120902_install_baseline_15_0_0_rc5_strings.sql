-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026120233_install_sentence_case_member_4
-- 15.0.0-RC4 to 15.0.0-RC5: the .sql migrations that change strings or modules, which install SQL does not show, as they were.

-- 2026120233_install_sentence_case_member_4
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Media manager' WHERE `k`.`Key` IN ('_bx_media_uploader_title', '_bx_media_uploader_popup_title') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Media Manager';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Drag & drop your files or browse' WHERE `k`.`Key` IN ('_bx_media_uploader_filepond_labelIdle') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Drag & Drop your files or Browse';

