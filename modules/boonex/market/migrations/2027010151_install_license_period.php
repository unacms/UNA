<?php defined('BX_DOL') or die('hack attempt');
/* UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */

// Match the archive column order used when moving refunded or expired licenses.
foreach (['bx_market_licenses', 'bx_market_licenses_deleted'] as $sTable) {
    BxDolMigrationsHelper::addColumn($sTable, 'paid_until', 'int(11) unsigned NOT NULL DEFAULT 0 AFTER `new`');
    BxDolMigrationsHelper::addColumn($sTable, 'unpaid', 'int(11) unsigned NOT NULL DEFAULT 0 AFTER `paid_until`');
}
BxDolMigrationsHelper::addIndex('bx_market_licenses', 'buyer_unpaid', ['profile_id', 'unpaid']);
BxDolMigrationsHelper::addIndex('bx_market_licenses', 'renewal', ['type', 'paid_until', 'expired']);
