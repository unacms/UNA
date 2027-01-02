<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */

// The fold carries PHP before the install rows. Create the uniquely keyed source
// here so the stock insert cannot discard the upload boundary on a folded upgrade.
$oDb = BxDolDb::getInstance();
$sObject = 'bx_videos_video_mp4_fhd';
$iLast = (int)$oDb->getOne("SELECT COALESCE(MAX(`id`), 0) FROM `bx_videos_videos`");
$oDb->query("INSERT INTO `sys_objects_transcoder` (`object`, `storage_object`, `source_type`, `source_params`, `private`, `atime_tracking`, `atime_pruning`, `ts`, `override_class_name`, `override_class_file`)
    SELECT :object, 'bx_videos_media_resized', 'Storage', :source, 'no', 0, 0, 0, 'BxDolTranscoderVideo', ''
    FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_transcoder` WHERE `object` = :existing)", [
    'object' => $sObject,
    'source' => serialize(['object' => 'bx_videos_videos', 'after_id' => $iLast]),
    'existing' => $sObject,
]);
