-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Sentence case in titles, menu items, buttons and form captions that members see (una-vocabulary skill).
-- Each English string changes only while it still has its shipped text, so an operator's own wording stays.
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Your name' WHERE `k`.`Key` IN ('_bx_contact_form_contact_input_name') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Your Name';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Security image' WHERE `k`.`Key` IN ('_bx_contact_form_contact_input_captcha') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Security Image';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Contact us' WHERE `k`.`Key` IN ('_bx_contact_page_title_contact', '_bx_contact_page_block_title_form') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Contact Us';
