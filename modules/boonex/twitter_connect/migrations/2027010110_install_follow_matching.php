<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

$oDb = BxDolDb::getInstance();
$sColumn = "SELECT CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bx_twitter_accounts' AND COLUMN_NAME = 'remote_profile' AND DATA_TYPE = 'varchar'";
if ((int)$oDb->getOne($sColumn) === 16)
    $oDb->query("ALTER TABLE `bx_twitter_accounts` MODIFY `remote_profile` VARCHAR(32) CHARACTER SET utf8 COLLATE utf8_bin NOT NULL");

if (!$oDb->getOne("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bx_twitter_accounts' AND COLUMN_NAME = 'discoverable'"))
    $oDb->query("ALTER TABLE `bx_twitter_accounts` ADD `discoverable` TINYINT UNSIGNED NOT NULL DEFAULT 0");
