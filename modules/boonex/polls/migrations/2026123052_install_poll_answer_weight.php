<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */

BxDolMigrationsHelper::addColumn('bx_polls_subentries', 'weight', "tinyint NOT NULL default '1'");
