-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

UPDATE `sys_objects_cmts`
SET `ClassName` = 'BxClssCmts', `ClassFile` = 'modules/boonex/classes/classes/BxClssCmts.php'
WHERE `Name` = 'bx_classes' AND `Module` = 'bx_classes' AND `Table` = 'bx_classes_cmts'
    AND `ClassName` = '' AND `ClassFile` = '';

INSERT INTO `sys_form_pre_values` (`Key`, `Value`, `Order`, `LKey`, `LKey2`)
SELECT 'bx_classes_cmts', '4', 4, '_bx_classes_cmts_single_answer', '' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_form_pre_values` WHERE `Key` = 'bx_classes_cmts' AND `Value` = '4')
    AND EXISTS (SELECT 1 FROM `sys_objects_cmts` WHERE `Name` = 'bx_classes' AND `ClassName` = 'BxClssCmts');
