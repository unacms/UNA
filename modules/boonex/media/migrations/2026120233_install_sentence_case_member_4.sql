-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Sentence case in titles, menu items, buttons and form captions that members see (una-vocabulary skill).
-- Each English string changes only while it still has its shipped text, so an operator's own wording stays.
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Media manager' WHERE `k`.`Key` = '_bx_media_uploader_title' AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Media Manager';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Media manager' WHERE `k`.`Key` = '_bx_media_uploader_popup_title' AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Media Manager';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Drag & drop your files or browse' WHERE `k`.`Key` = '_bx_media_uploader_filepond_labelIdle' AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Drag & Drop your files or Browse';
