-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Sentence case in titles, menu items, buttons and form captions that members see (una-vocabulary skill).
-- Each English string changes only while it still has its shipped text, so an operator's own wording stays.
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Add pricing plan' WHERE `k`.`Key` IN ('_bx_acl_popup_title_price_add') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Add Pricing Plan';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Edit pricing plan' WHERE `k`.`Key` IN ('_bx_acl_popup_title_price_edit') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Edit Pricing Plan';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = '''{0}'' membership level actions' WHERE `k`.`Key` IN ('_bx_acl_txt_x_actions') AND `l`.`Name` = 'en' AND BINARY `s`.`String` = '''{0}'' Membership Level Actions';
