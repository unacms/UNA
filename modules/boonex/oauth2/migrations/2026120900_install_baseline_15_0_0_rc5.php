<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * UNA-Migration-Baseline-Covers: 2026110601_consent_texts_en 2026110990_rc4_oauth2_version 2026111300_consent_page 2026111301_consent_page_en 2026111934_connected_apps_en 2026112197_consent_no_profile_en 2026112201_sentence_case_member_en 2026120300_install_profile_pins 2026120301_install_profile_pins_en
 *
 * 15.0.0-RC4 to 15.0.0-RC5: what the install SQL of the two releases differs in, written by scripts/release/fold.php.
 */

BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_oauth_profile_pins` (
  `client_id` varchar(80) NOT NULL,
  `profile_id` int(10) unsigned NOT NULL,
  `added` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`client_id`,`profile_id`),
  KEY `profile_id` (`profile_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');


