<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * Menus: the shape of a menu's buttons (Studio > Navigation > a menu > Button shape), which the site and the apps both
 * read. Empty is automatic, so every existing menu stays as it is.
 */

$oDb = BxDolDb::getInstance();

BxDolMigrationsHelper::addColumn('sys_objects_menu', 'button_shape', "varchar(16) NOT NULL DEFAULT '' AFTER `button_size`");

// Menu objects are cached as whole rows: without this the new column is missing from them until the cache expires.
$oDb->cleanCache('sys_menu_objects');

return true;
