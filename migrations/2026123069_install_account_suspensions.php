<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */

BxDolMigrationsHelper::addColumn('sys_profiles', 'account_suspended_until', 'int unsigned DEFAULT NULL');
BxDolMigrationsHelper::addIndex('sys_profiles', 'account_expiry', ['type', 'account_suspended_until']);
