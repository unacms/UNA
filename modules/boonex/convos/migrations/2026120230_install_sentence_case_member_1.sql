-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Sentence case in titles, menu items, buttons and form captions that members see (una-vocabulary skill).
-- Each English string changes only while it still has its shipped text, so an operator's own wording stays.
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Group message' WHERE `k`.`Key` IN ('_bx_cnv_menu_item_title_message_group') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Group Message';
