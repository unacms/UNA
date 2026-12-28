<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * UNA-Migration-Baseline-Covers: 2026110930_rc4_messenger 2026110990_rc4_messenger_version 2026111120_apps_menu_messages 2026111121_apps_menu_messages_en 2026111710_contacts_block_compact_title 2026112010_neutral_menu_icons 2026112079_english_grammar_en 2026112111_no_jot_server_informer_en 2026112150_empty_states_en 2026112170_vocabulary_en 2026112193_neutral_nav_icons 2026112194_search_placeholder_en 2026112195_lucide_icon_names 2026112200_wording_modules_en 2026112201_sentence_case_member_en 2026112202_sentence_case_studio_en 2026112330_success_toasts_en 2026112345_message_action_first 2026112373_video_calls_off 2026112374_video_calls_off_en 2026112721_email_notification_en 2026112723_email_notification_ru 2026120210_install_option_captions_en 2026120230_install_sentence_case_member_1 2026120810_install_strings_since_rc4_en 2026121010_install_reply_threads 2026121011_enable_reply_in_thread_off 2026121012_install_reply_threads_en 2026121040_enable_livekit_calls 2026121041_install_livekit_calls_en 2026121043_install_call_popup_buttons_en 2026121170_install_call_provider 2026121171_install_call_ended_en
 *
 * 15.0.0-RC4 to 15.0.0-RC5: what the install SQL of the two releases differs in, written by scripts/release/fold.php.
 */

BxDolMigrationsHelper::addIndex('bx_messenger_jots', 'lot_reply', array (
  0 => 'lot_id',
  1 => 'reply',
), '');
BxDolMigrationsHelper::addColumn('bx_messenger_lots_settings', 'hide_replies', 'tinyint(1) NOT NULL DEFAULT 0 AFTER `icon`');
BxDolMigrationsHelper::addColumn('bx_messenger_jvc_track', 'provider', 'varchar(16) NOT NULL DEFAULT \'\' AFTER `joined`');

// 2026121010_install_reply_threads
$mixedResult = (static function () {
    BxDolMigrationsHelper::addIndex('bx_messenger_jots', 'lot_reply', ['lot_id', 'reply']);
    BxDolMigrationsHelper::addColumn('bx_messenger_lots_settings', 'hide_replies', "tinyint(1) NOT NULL DEFAULT '0' AFTER `icon`");
})();
if (is_callable($mixedResult))
    $mixedResult = $mixedResult();
if ($mixedResult === false)
    throw new RuntimeException('2026121010_install_reply_threads returned false');

// 2026121170_install_call_provider
$mixedResult = (static function () {
    BxDolMigrationsHelper::addColumn('bx_messenger_jvc_track', 'provider', "varchar(16) NOT NULL default '' AFTER `joined`");
})();
if (is_callable($mixedResult))
    $mixedResult = $mixedResult();
if ($mixedResult === false)
    throw new RuntimeException('2026121170_install_call_provider returned false');


