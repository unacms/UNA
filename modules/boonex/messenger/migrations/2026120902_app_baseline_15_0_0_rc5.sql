-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- UNA-Migration-Baseline-Covers: 2026110930_rc4_messenger 2026110990_rc4_messenger_version 2026111120_apps_menu_messages 2026111121_apps_menu_messages_en 2026111710_contacts_block_compact_title 2026112010_neutral_menu_icons 2026112079_english_grammar_en 2026112111_no_jot_server_informer_en 2026112150_empty_states_en 2026112170_vocabulary_en 2026112193_neutral_nav_icons 2026112194_search_placeholder_en 2026112195_lucide_icon_names 2026112200_wording_modules_en 2026112201_sentence_case_member_en 2026112202_sentence_case_studio_en 2026112330_success_toasts_en 2026112345_message_action_first 2026112373_video_calls_off 2026112374_video_calls_off_en 2026112721_email_notification_en 2026112723_email_notification_ru 2026120210_install_option_captions_en 2026120230_install_sentence_case_member_1 2026120810_install_strings_since_rc4_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the app SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_toolbar_member' AND `module` = 'bx_messenger' AND `name` = 'notifications-messenger' AND `icon` = 'comments col-green1';
UPDATE `sys_menu_items` SET `icon` = 'inbox' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'inbox' AND `icon` = 'inbox col-red3';
UPDATE `sys_menu_items` SET `icon` = 'message-circle' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'direct' AND `icon` = 'comment col-blue1';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'threads' AND `icon` = 'comments col-blue2';
UPDATE `sys_menu_items` SET `icon` = 'bookmark' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'saved' AND `icon` = 'bookmark col-red1';
UPDATE `sys_menu_items` SET `icon` = 'star' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'favorites' AND `icon` = 'star col-red2';
UPDATE `sys_menu_items` SET `active_api` = '1' WHERE `set_name` = 'sys_apps_menu' AND `module` = 'bx_messenger' AND `name` = 'messenger-messages' AND `active_api` = '0';
