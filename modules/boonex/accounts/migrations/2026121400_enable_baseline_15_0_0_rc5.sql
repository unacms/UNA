-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110990_rc4_accounts_version 2026112002_grid_engine_administration 2026112170_vocabulary_en 2026112195_lucide_icon_names 2026120220_install_leftover_words_en 2026120233_install_sentence_case_member_4
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_accounts_administration' AND `cover` = '1';
UPDATE `sys_menu_items` SET `icon` = 'at-sign' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_accounts' AND `name` = 'accounts-administration' AND `icon` = 'at' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
