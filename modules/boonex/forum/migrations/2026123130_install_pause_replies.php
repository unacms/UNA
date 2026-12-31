<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

BxDolMigrationsHelper::addColumn('bx_forum_discussions', 'replies_paused', "tinyint(1) NOT NULL DEFAULT '0' AFTER `lock`");

$oDb = BxDolDb::getInstance();
$oDb->query("INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`)
    SELECT 'bx_forum', 'bx_forum', 'replies_paused', '1', '', 0, 'switcher', '_bx_forum_form_entry_input_pause_replies', '_bx_forum_form_entry_input_pause_replies', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0
    WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_forum' AND `name` = 'replies_paused')");

// Place the switch before the existing actions without reordering custom fields.
foreach (['bx_forum_entry_add' => 'do_submit', 'bx_forum_entry_edit' => 'controls'] as $sDisplay => $sBefore) {
    $aRows = $oDb->getAllWithKey("SELECT `input_name`, `order` FROM `sys_form_display_inputs` WHERE `display_name` = :display", 'input_name', ['display' => $sDisplay]);
    if (!isset($aRows[$sBefore]) || isset($aRows['replies_paused']))
        continue;

    $aParams = ['display' => $sDisplay, 'position' => (int)$aRows[$sBefore]['order']];
    $oDb->query("UPDATE `sys_form_display_inputs` SET `order` = `order` + 1 WHERE `display_name` = :display AND `order` >= :position", $aParams);
    $oDb->query("INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
        VALUES (:display, 'replies_paused', 2147483647, 1, :position)", $aParams);
}
