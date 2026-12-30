<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

BxDolMigrationsHelper::addColumn('sys_objects_search_extended', 'remember_filters', "tinyint(1) NOT NULL DEFAULT '0' AFTER `filter`");
