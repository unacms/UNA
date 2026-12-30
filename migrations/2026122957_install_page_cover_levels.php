<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 * Only the selected-levels cover mode reads the mask. Existing audiences are unchanged.
 */
BxDolMigrationsHelper::addColumn('sys_objects_page', 'cover_levels', "int(11) DEFAULT NULL AFTER `cover`");
BxDolMigrationsHelper::addColumn('sys_pages_sections', 'cover_levels', "int(11) NOT NULL DEFAULT '0' AFTER `cover`");
