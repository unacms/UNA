<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */
BxDolMigrationsHelper::addColumn('sys_objects_page', 'layout_rows', 'TEXT NULL AFTER `layout_id`');
