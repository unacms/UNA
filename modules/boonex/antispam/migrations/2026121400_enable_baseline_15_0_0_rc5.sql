-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026111911_email_layout_en 2026112079_english_grammar_en 2026112170_vocabulary_en 2026112195_lucide_icon_names 2026112200_wording_modules_en 2026112202_sentence_case_studio_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_antispam_dnsbl' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_antispam_ip_table' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_antispam_block_log' AND `cover` = '1';
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_antispam_grid_dnsbl' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_grid_actions` SET `icon` = 'pencil-line' WHERE `object` = 'bx_antispam_grid_ip_table' AND `type` = 'single' AND `name` = 'edit' AND `icon` = 'pencil-alt' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_grid_actions` SET `icon` = 'x' WHERE `object` = 'bx_antispam_grid_ip_table' AND `type` = 'single' AND `name` = 'delete' AND `icon` = 'remove' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
