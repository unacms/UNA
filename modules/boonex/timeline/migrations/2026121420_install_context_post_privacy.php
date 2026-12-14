<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 *
 * Feed: the post about a new group, event, space or other context is visible to everyone who may see the context
 * again. From 15.0.0-RC4 such a post was taken for a new member's welcome post, and rendering it stored "only me"
 * (2) as its privacy. The text is built again on every render, the stored privacy is not, so it is copied from the
 * context here. People, organizations and workspaces keep "only me": their post is the welcome post.
 */

$oDb = BxDolDb::getInstance();

/*
 * Profile modules only, without the ones that act as profiles (people, organizations, workspaces: bit 2 of
 * `sys_modules`.`subtypes`, 1 << BX_DOL_MODULE_SUBTYPE_PROFILE), which keep their welcome post's privacy.
 */
$aTypes = $oDb->getAll("SELECT DISTINCT `e`.`type` FROM `bx_timeline_events` AS `e` INNER JOIN `sys_modules` AS `m` ON `m`.`name` = `e`.`type` AND (`m`.`subtypes` & 2) = 0 WHERE `e`.`action` = 'added' AND `e`.`object_privacy_view` = '2' AND EXISTS (SELECT 1 FROM `sys_profiles` AS `p` WHERE `p`.`type` = `e`.`type`)");
foreach((is_array($aTypes) ? $aTypes : []) as $aType) {
    $sType = $aType['type'];

    // The context's own view privacy: its data table, as its privacy object names it.
    $aPrivacy = $oDb->getRow("SELECT `table`, `table_field_id` FROM `sys_objects_privacy` WHERE `object` = :object", ['object' => $sType . '_allow_view_to']);
    if(empty($aPrivacy) || !preg_match('/^[A-Za-z0-9_]+$/D', $aPrivacy['table']) || !preg_match('/^[A-Za-z0-9_]+$/D', $aPrivacy['table_field_id']))
        continue;

    $sTable = $aPrivacy['table'];
    if(!$oDb->getOne("SELECT 1 FROM `information_schema`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :table AND `COLUMN_NAME` = 'allow_view_to'", ['table' => $sTable]))
        continue;

    $oDb->query("UPDATE `bx_timeline_events` AS `e` INNER JOIN `" . $sTable . "` AS `d` ON `d`.`" . $aPrivacy['table_field_id'] . "` = `e`.`object_id` SET `e`.`object_privacy_view` = `d`.`allow_view_to` WHERE `e`.`type` = :type AND `e`.`action` = 'added' AND `e`.`object_privacy_view` = '2'", ['type' => $sType]);
}
