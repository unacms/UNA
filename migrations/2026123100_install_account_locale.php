<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

BxDolMigrationsHelper::addColumn('sys_accounts', 'preferred_language', "varchar(32) NOT NULL DEFAULT '' AFTER `lang_id`");
BxDolMigrationsHelper::addColumn('sys_accounts', 'preferred_timezone', "varchar(64) NOT NULL DEFAULT '' AFTER `preferred_language`");
