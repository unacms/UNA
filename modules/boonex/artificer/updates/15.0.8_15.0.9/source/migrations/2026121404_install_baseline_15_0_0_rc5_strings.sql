-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026110931_rc4_artificer_en 2026110990_rc4_artificer_version 2026111871_header_width_align 2026111874_header_width_align_en 2026111886_page_width_designer 2026112170_vocabulary_en 2026112201_sentence_case_member_en 2026112202_sentence_case_studio_en 2026112302_custom_images_lucide_en 2026112312_splash_system_title 2026112313_splash_system_title_en 2026112900_artificer_htmx_caption_en 2026120252_install_menu_names 2026120253_install_menu_info_en 2026120254_enable_menu_info 2026120260_enable_compact_site_menu 2026120261_install_compact_site_menu_en
-- 15.0.0-RC4 to 15.0.0-RC5: the .sql migrations that change strings or modules, which install SQL does not show, as they were.

-- 2026120252_install_menu_names
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Compact menu' WHERE `k`.`Key` = '_bx_artificer_menu_title_sidebar_site' AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Site Sidebar Navigation';
UPDATE `sys_localization_strings` AS `s` INNER JOIN `sys_localization_keys` AS `k` ON `k`.`ID` = `s`.`IDKey` INNER JOIN `sys_localization_languages` AS `l` ON `l`.`ID` = `s`.`IDLanguage` SET `s`.`String` = 'Compact menu' WHERE `k`.`Key` = '_bx_artificer_menu_template_title_sidebar_site' AND `l`.`Name` = 'en' AND BINARY `s`.`String` = 'Site Sidebar Navigation';

