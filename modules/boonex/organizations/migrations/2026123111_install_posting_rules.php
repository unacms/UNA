<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */

BxDolMigrationsHelper::addColumn('bx_organizations_data', 'posting_rules', 'text NULL AFTER `allow_post_to`');
