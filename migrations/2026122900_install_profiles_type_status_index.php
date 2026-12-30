<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 *
 * Studio > Dashboard > Users counts the active profiles of the profile apps: this index has every column that takes, so the
 * whole table is not read.
 */

BxDolMigrationsHelper::addIndex('sys_profiles', 'type_status_account', ['type', 'status', 'account_id']);
