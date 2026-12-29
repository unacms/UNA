<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */

BxDolMigrationsHelper::addColumn('sys_accounts', 'appear_offline', "tinyint(1) unsigned NOT NULL DEFAULT '0' AFTER `receive_news`");
