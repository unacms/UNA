<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 * Existing messages are ready on the first run after upgrade.
 */
foreach (['sys_queue_email', 'sys_queue_push'] as $sTable) {
    BxDolMigrationsHelper::addColumn($sTable, 'failures', 'tinyint unsigned NOT NULL DEFAULT 0');
    BxDolMigrationsHelper::addColumn($sTable, 'ready_at', 'datetime NOT NULL DEFAULT CURRENT_TIMESTAMP');
    BxDolMigrationsHelper::addIndex($sTable, 'delivery', ['ready_at', 'id']);
}
