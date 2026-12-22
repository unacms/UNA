<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 */

BxDolMigrationsHelper::addColumn('bx_podcasts_podcasts', 'source', "varchar(16) NOT NULL DEFAULT 'manual' AFTER `link`");
BxDolMigrationsHelper::addColumn('bx_podcasts_podcasts', 'external_url', "varchar(255) NOT NULL DEFAULT '' AFTER `source`");
BxDolMigrationsHelper::addColumn('bx_podcasts_files2podcasts', 'external_id', 'varchar(255) DEFAULT NULL AFTER `file_id`');
BxDolMigrationsHelper::addColumn('bx_podcasts_files2podcasts', 'text', 'text NOT NULL AFTER `title`');
BxDolMigrationsHelper::addIndex('bx_podcasts_files2podcasts', 'content_external', ['content_id', 'external_id(191)'], 'UNIQUE');

// Insert beside the existing controls, preserving the order and visibility of Studio fields.
$oDb = BxDolDb::getInstance();
foreach (['bx_podcasts_entry_add', 'bx_podcasts_entry_edit', 'bx_podcasts_media_edit'] as $sDisplay) {
    $aFields = $oDb->getAllWithKey("SELECT `input_name`, `order` FROM `sys_form_display_inputs` WHERE `display_name` = :display", 'input_name', ['display' => $sDisplay]);
    if (!$aFields)
        continue;

    $bMedia = $sDisplay === 'bx_podcasts_media_edit';
    $iPosition = $bMedia ? ($aFields['title']['order'] ?? 1) + 1 : ($aFields['pictures']['order'] ?? 7);
    // Work backwards so both sides of the original upload slot stay in place.
    $aNew = $bMedia ? ['text' => $iPosition] : ['external_url' => $iPosition + 1, 'source' => $iPosition];
    foreach ($aNew as $sField => $iOrder) {
        if (isset($aFields[$sField]))
            continue;

        $aParams = ['display' => $sDisplay, 'position' => $iOrder];
        $oDb->query("UPDATE `sys_form_display_inputs` SET `order` = `order` + 1 WHERE `display_name` = :display AND `order` >= :position", $aParams);
        $oDb->query("INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `active`, `order`) VALUES (:display, :field, 1, :position)", $aParams + ['field' => $sField]);
    }
}
