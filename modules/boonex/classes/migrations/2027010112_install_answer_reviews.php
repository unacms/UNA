<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

BxDolMigrationsHelper::addColumn('bx_classes_cmts', 'cmt_answer', "enum('','pending','approved','rejected') NOT NULL DEFAULT '' AFTER `cmt_pinned`");
BxDolDb::getInstance()->query("INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`)
    SELECT 'bx_classes_completed_when', '3', 3, '_bx_classes_completed_when_approved', '' FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_classes_completed_when' AND `Value` = '3')
    AND EXISTS (SELECT 1 FROM `sys_objects_cmts` WHERE `Name` = 'bx_classes' AND `ClassName` = 'BxClssCmts')");
