<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * Reserve IDs below 1000 for fixed system menu templates. Keep existing IDs and higher counters.
 */
$oDb = BxDolDb::getInstance();
$iNextId = $oDb->getOne("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys_menu_templates'");
if ($iNextId === false || $iNextId === null) {
    return false;
}

if ((int)$iNextId < 1000) {
    return $oDb->query("ALTER TABLE `sys_menu_templates` AUTO_INCREMENT = 1000") !== false;
}
