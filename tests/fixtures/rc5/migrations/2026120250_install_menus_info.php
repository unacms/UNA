<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * Menus: a description of what a menu is for and where it shows (a language key), for Studio > Navigation.
 * Empty by default, so no row needs a value.
 */

BxDolMigrationsHelper::addColumn('sys_objects_menu', 'info', "varchar(255) NOT NULL DEFAULT '' AFTER `title_public`");
