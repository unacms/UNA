-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026111911_email_layout_en 2026112079_english_grammar_en 2026120233_install_sentence_case_member_4 2026120330_enable_site_menu_contact 2026120331_app_site_menu_contact 2026120430_enable_footer_contact_order 2026120431_app_footer_contact
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'sys_footer' AND `module` = 'bx_contact' AND `name` = 'contact' AND `active_api` = '0';
UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'sys_site_visitor' AND `module` = 'bx_contact' AND `name` = 'contact' AND `active_api` = '0';
