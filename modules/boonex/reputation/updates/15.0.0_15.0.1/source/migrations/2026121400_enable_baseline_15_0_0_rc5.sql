-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_reputation 2026112079_english_grammar_en 2026112200_wording_modules_en 2026120220_install_leftover_words_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reputation_leaderboard' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reputation_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reputation_history' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_reputation_info' AND `cover` = '1';
UPDATE `sys_menu_items` SET `order` = '24' WHERE `set_name` = 'sys_site' AND `module` = 'bx_reputation' AND `name` = 'leaderboard' AND `order` = '23';
