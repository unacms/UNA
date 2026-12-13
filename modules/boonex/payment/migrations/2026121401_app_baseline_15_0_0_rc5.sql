-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_payment 2026110931_rc4_payment_en 2026110990_rc4_payment_version 2026111898_settings_profile_section 2026111911_email_layout_en 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112170_vocabulary_en 2026112200_wording_modules_en 2026112201_sentence_case_member_en 2026120220_install_leftover_words_en 2026120233_install_sentence_case_member_4 2026121145_install_join_errors_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_menu_items` SET `icon` = 'shopping-cart' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'system' AND `name` = 'cart' AND `icon` = 'cart-plus';
UPDATE `sys_menu_items` SET `icon` = 'shopping-cart' WHERE `set_name` = 'sys_account_notifications' AND `module` = 'system' AND `name` = 'orders' AND `icon` = 'cart-arrow-down';
UPDATE `sys_menu_items` SET `icon` = 'shopping-cart col-green3' WHERE `set_name` = 'sys_account_dashboard' AND `module` = 'system' AND `name` = 'dashboard-orders' AND `icon` = 'cart-arrow-down col-green3';
UPDATE `sys_menu_items` SET `parent_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_menu_items` WHERE `set_name` = 'sys_account_settings' AND `module` = 'system' AND `name` = 'account-settings-section-profile' ORDER BY `id` LIMIT 1) AS `ref`) WHERE `set_name` = 'sys_account_settings' AND `module` = 'bx_payment' AND `name` = 'payment-details' AND `parent_id` = '0';
UPDATE `sys_menu_items` SET `config_api` = '' WHERE `set_name` = 'sys_account_settings' AND `module` = 'bx_payment' AND `name` = 'payment-details' AND `config_api` = '{\"group\":\"profile\"}';
UPDATE `sys_menu_items` SET `order` = '10' WHERE `set_name` = 'sys_account_settings' AND `module` = 'bx_payment' AND `name` = 'payment-details' AND `order` = '9';
