-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026111214_auth_title_en 2026111911_email_layout_en 2026112079_english_grammar_en 2026112082_option_group_caption 2026112170_vocabulary_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_options` SET `caption` = '_bx_azrb2c_option_group' WHERE `name` = 'bx_azrb2c_group' AND `caption` = 'bx_azrb2c_option_group';
