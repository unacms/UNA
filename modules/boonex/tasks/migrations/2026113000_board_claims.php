<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * Tasks: who has claimed a task and until when (claimed_by, lease_until), as install.sql has them.
 * MySQL has no ADD COLUMN IF NOT EXISTS, so each column and the key are checked first.
 */

$oDb = BxDolDb::getInstance();
if(!$oDb->isFieldExists('bx_tasks_tasks', 'claimed_by') && $oDb->query("ALTER TABLE `bx_tasks_tasks` ADD `claimed_by` int(11) NOT NULL default '0' AFTER `number_context_id`") === false)
    return false;
if(!$oDb->isFieldExists('bx_tasks_tasks', 'lease_until') && $oDb->query("ALTER TABLE `bx_tasks_tasks` ADD `lease_until` int(11) NOT NULL default '0' AFTER `claimed_by`") === false)
    return false;
if(!$oDb->getOne("SELECT COUNT(*) FROM `information_schema`.`STATISTICS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'bx_tasks_tasks' AND `INDEX_NAME` = 'claimed_by'") && $oDb->query("ALTER TABLE `bx_tasks_tasks` ADD KEY `claimed_by` (`claimed_by`)") === false)
    return false;

return true;
