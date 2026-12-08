-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- UNA-Migration-Baseline-Covers: 2026112201_studio_icon_module_name 2026120220_install_leftover_words_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the install SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_std_pages` SET `icon` = 'bx_smtp@modules/boonex/smtpmailer/|std-icon.svg' WHERE `name` = 'bx_smtp' AND `icon` = 'bx_smtpmailer@modules/boonex/smtpmailer/|std-icon.svg';
UPDATE `sys_std_widgets` SET `icon` = 'bx_smtp@modules/boonex/smtpmailer/|std-icon.svg' WHERE `module` = 'bx_smtp' AND `type` = 'configuration' AND `caption` = '_bx_smtp' AND `icon` = 'bx_smtpmailer@modules/boonex/smtpmailer/|std-icon.svg';
