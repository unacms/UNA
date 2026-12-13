<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * Timer logging commits the timer, track, time totals and budget together.
 * Converting a table rebuilds it. Check each engine so a restart skips completed work.
 */
$oDb = BxDolDb::getInstance();
foreach (['bx_tasks_timers', 'bx_tasks_time_track', 'bx_tasks_time', 'bx_tasks_budget'] as $sTable) {
    $sQuery = "SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?";
    if ($oDb->getOne($sQuery, [$sTable]) === 'InnoDB')
        continue;
    if ($oDb->query("ALTER TABLE `" . $sTable . "` ENGINE=InnoDB") === false || $oDb->getOne($sQuery, [$sTable]) !== 'InnoDB')
        return false;
}
return true;
