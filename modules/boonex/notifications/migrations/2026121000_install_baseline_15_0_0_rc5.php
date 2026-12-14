<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * UNA-Migration-Baseline-Covers: 2026110900_apps_menu_notifications 2026110930_rc4_notifications 2026110931_rc4_notifications_en 2026110990_rc4_notifications_version 2026111202_empty_state_en 2026111203_empty_state_ru 2026111898_settings_profile_section 2026111911_email_layout_en 2026112079_english_grammar_en 2026112160_dashboard_notifications 2026112170_vocabulary_en 2026112195_lucide_icon_names 2026112201_sentence_case_member_en 2026112202_sentence_case_studio_en 2026112330_success_toasts_en 2026112345_phone_header_bell 2026112346_settings_toggles_only 2026112530_etemplates_filter 2026112720_email_summary_length 2026120210_install_email_wording_en 2026120230_install_sentence_case_member_1 2026120280_install_email_digest 2026120281_enable_email_digest 2026120282_install_email_digest_en 2026120380_enable_options_categories 2026120381_install_options_categories_en 2026120810_install_strings_since_rc4_en
 *
 * 15.0.0-RC4 to 15.0.0-RC5: what the install SQL of the two releases differs in, written by scripts/release/fold.php.
 */

BxDolMigrationsHelper::addColumn('bx_notifications_settings', 'important', 'tinyint(4) NOT NULL DEFAULT 0 AFTER `order`');
BxDolMigrationsHelper::addColumn('bx_notifications_aggregator', 'send_at', 'int(11) NOT NULL DEFAULT 0 AFTER `delivery`');
BxDolMigrationsHelper::addIndex('bx_notifications_aggregator', 'send_at', array (
  0 => 'send_at',
), '');
BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_notifications_digest` (
  `profile_id` int(11) NOT NULL DEFAULT 0,
  `delivery` varchar(16) NOT NULL DEFAULT \'email\',
  `frequency` varchar(16) NOT NULL DEFAULT \'\',
  `daily_hour` tinyint(4) NOT NULL DEFAULT -1,
  `last_sent` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`profile_id`,`delivery`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');

// 2026120280_install_email_digest
$mixedResult = (static function () {
    $oDb = BxDolDb::getInstance();

    $oDb->query("CREATE TABLE IF NOT EXISTS `bx_notifications_digest` (
      `profile_id` int(11) NOT NULL default '0',
      `delivery` varchar(16) NOT NULL default 'email',
      `frequency` varchar(16) NOT NULL default '',
      `daily_hour` tinyint(4) NOT NULL default '-1',
      `last_sent` int(11) NOT NULL default '0',
      PRIMARY KEY (`profile_id`, `delivery`)
    )");

    BxDolMigrationsHelper::addColumn('bx_notifications_aggregator', 'send_at', "int(11) NOT NULL default '0'");
    BxDolMigrationsHelper::addIndex('bx_notifications_aggregator', 'send_at', ['send_at']);

    if(BxDolMigrationsHelper::addColumn('bx_notifications_settings', 'important', "tinyint(4) NOT NULL default '0'"))
        $oDb->query("UPDATE `bx_notifications_settings` SET `important`=1 WHERE `delivery`='email' AND (`group` IN ('action_required', 'invite') OR (`group`='join' AND `type`='personal'))");
})();
if (is_callable($mixedResult))
    $mixedResult = $mixedResult();
if ($mixedResult === false)
    throw new RuntimeException('2026120280_install_email_digest returned false');

BxDolMigrationsHelper::sql(<<<'SQL'
UPDATE `bx_notifications_settings` SET `important` = '1' WHERE `handler_id` = '15' AND `delivery` = 'email' AND `type` = 'personal' AND `important` = '0';
SQL);


