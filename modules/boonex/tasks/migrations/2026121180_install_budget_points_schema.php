<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * Tasks: what #6731 and #6750 (budget in points, usage rates) and #6783 (defaults of due_date and
 * tasks_list) changed in install.sql without a migration. Without bx_tasks_budget_usage_rates
 * logging time answered 503 "Database query error" on updated sites.
 * MySQL has no ADD COLUMN IF NOT EXISTS, so each column is checked first.
 */

$oDb = BxDolDb::getInstance();

if($oDb->query("CREATE TABLE IF NOT EXISTS `bx_tasks_budget_usage_rates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `context_id` int(11) NOT NULL default '0',
  `profile_id` int(11) NOT NULL default '0',
  `rate` float NOT NULL default '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `performer` (`context_id`, `profile_id`)
)") === false)
    return false;

$aColumns = [
    ['bx_tasks_time_track', 'points', "float NOT NULL default '0' AFTER `text`"],
    ['bx_tasks_budget', 'points_total', "float NOT NULL default '0' AFTER `value_spent`"],
    ['bx_tasks_budget', 'points_spent', "float NOT NULL default '0' AFTER `points_total`"],
    ['bx_tasks_budget_track', 'points', "float NOT NULL default '0' AFTER `value`"],
];
foreach($aColumns as $aColumn) {
    list($sTable, $sColumn, $sDefinition) = $aColumn;
    if(!$oDb->isFieldExists($sTable, $sColumn) && $oDb->query("ALTER TABLE `" . $sTable . "` ADD `" . $sColumn . "` " . $sDefinition) === false)
        return false;
}

//--- due_date and tasks_list got a default: an insert that leaves them out no longer fails in strict mode.
foreach(['due_date', 'tasks_list'] as $sColumn) {
    $mixedDefault = $oDb->getOne("SELECT `COLUMN_DEFAULT` FROM `information_schema`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'bx_tasks_tasks' AND `COLUMN_NAME` = ?", [$sColumn]);
    if($mixedDefault !== null && $mixedDefault !== false && $mixedDefault !== 'NULL')
        continue;

    if($oDb->query("ALTER TABLE `bx_tasks_tasks` MODIFY `" . $sColumn . "` int(11) NOT NULL default '0'") === false)
        return false;
}

return true;
