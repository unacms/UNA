<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 */

BxDolMigrationsHelper::addColumn('bx_organizations_data', 'obfuscate_faces', "tinyint(4) NOT NULL DEFAULT '0'");
