-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026112201_studio_icon_module_name 2026120220_install_leftover_words_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_options_types` SET `icon` = 'bx_smtp@modules/boonex/smtpmailer/|std-icon.svg' WHERE `name` = 'bx_smtp' AND `icon` = 'bx_smtpmailer@modules/boonex/smtpmailer/|std-icon.svg';
