-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Compact menu: the header menu on small screens, named as the other menus are.
-- The English string changes only while it still has its shipped text.
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Compact menu' WHERE `k`.`Key` = '_bx_artificer_menu_title_sidebar_site' AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Site Sidebar Navigation';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Compact menu' WHERE `k`.`Key` = '_bx_artificer_menu_template_title_sidebar_site' AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Site Sidebar Navigation';
