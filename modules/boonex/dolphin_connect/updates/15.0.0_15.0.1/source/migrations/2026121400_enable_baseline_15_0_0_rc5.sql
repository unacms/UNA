-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026111214_auth_title_en 2026111215_auth_title_ru 2026111911_email_layout_en 2026112079_english_grammar_en 2026112170_vocabulary_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_dolcon_error' AND `cover` = '1';
