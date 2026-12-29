<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */

BxDolMigrationsHelper::addColumn('sys_accounts', 'two_factor', "tinyint(1) unsigned NOT NULL DEFAULT '0' AFTER `phone_confirmed`");
