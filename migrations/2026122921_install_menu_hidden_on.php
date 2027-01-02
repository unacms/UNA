<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Scope: install
// UNA-Migration-Min-System-Version: 15.0.0-RC5
BxDolMigrationsHelper::addColumn('sys_objects_menu', 'hidden_on', "tinyint(3) unsigned NOT NULL DEFAULT '0' AFTER `section_nav_small`");
