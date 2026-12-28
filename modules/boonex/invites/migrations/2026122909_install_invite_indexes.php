<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */

BxDolMigrationsHelper::addIndex('bx_inv_invites', 'sender', ['account_id', 'profile_id']);
BxDolMigrationsHelper::addIndex('bx_inv_invites', 'invite_key', ['key']);
