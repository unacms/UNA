<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */

// Keep the existing unique index and collation. NULL means no email was supplied.
$oDb = BxDolDb::getInstance();
$aEmail = $oDb->getRow("SHOW FULL COLUMNS FROM `sys_accounts` WHERE `Field` = 'email'");
if ($aEmail['Null'] === 'NO' && $aEmail['Type'] === 'varchar(255)' && preg_match('/^[a-zA-Z0-9_]+$/D', $aEmail['Collation']))
    $oDb->query("ALTER TABLE `sys_accounts` MODIFY `email` varchar(255) COLLATE " . $aEmail['Collation'] . " DEFAULT NULL");
