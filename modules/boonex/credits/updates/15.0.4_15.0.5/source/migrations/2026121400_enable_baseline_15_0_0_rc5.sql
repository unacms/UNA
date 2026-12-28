-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_credits 2026110931_rc4_credits_en 2026110933_rc4_credits_indexes 2026110990_rc4_credits_version 2026111600_homepage_menu_apps 2026111911_email_layout_en 2026112079_english_grammar_en 2026112170_vocabulary_en 2026112200_wording_modules_en 2026120220_install_leftover_words_en 2026120233_install_sentence_case_member_4
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_credits_home' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_credits_checkout' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_credits_orders_common' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_credits_orders_administration' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_credits_history_common' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_credits_history_administration' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_credits_withdrawals_common' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_credits_withdrawals_administration' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_credits_profiles_administration' AND `cover` = '1';
UPDATE `sys_menu_items` SET `order` = '11' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'bx_credits' AND `name` = 'notifications-credits' AND `order` = '9999';
