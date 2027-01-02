<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: enable
 */

// Already enabled sites do not run the installer step that registers transcoders.
// Keep these service calls in the folded upgrade as well.
$oDb = BxDolDb::getInstance();
$sObject = 'bx_videos_video_mp4_fhd';
foreach (['local' => 'bx_videos_media_resized', 'orig' => 'bx_videos_videos'] as $sKind => $sUnit) {
    $sName = 'sys_video_transcoder_' . $sKind . '_file_delete_' . $sObject;
    $sService = serialize([
        'module' => 'system',
        'method' => 'alert_response_file_delete_' . $sKind,
        'params' => [$sObject],
        'class' => 'TemplImageServices',
    ]);
    $oDb->query("INSERT INTO `sys_alerts_handlers` (`name`, `class`, `file`, `service_call`, `active`, `ts`, `timing`, `call_count`, `calls_per_request`)
        SELECT :name, '', '', :service, 1, 0, 0, 0, 0 FROM DUAL
        WHERE NOT EXISTS (SELECT 1 FROM `sys_alerts_handlers` WHERE `name` = :existing)",
        ['name' => $sName, 'service' => $sService, 'existing' => $sName]);
    $oDb->query("INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
        SELECT :unit, 'file_deleted', h.`id` FROM `sys_alerts_handlers` h
        WHERE h.`name` = :name AND NOT EXISTS (SELECT 1 FROM `sys_alerts` a
            WHERE a.`unit` = :storage AND a.`action` = 'file_deleted' AND a.`handler_id` = h.`id`)",
        ['unit' => $sUnit, 'storage' => $sUnit, 'name' => $sName]);
}
