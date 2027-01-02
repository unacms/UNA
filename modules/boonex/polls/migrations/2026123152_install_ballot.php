<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

BxDolMigrationsHelper::addColumn('bx_polls_entries', 'multiple_answers', "tinyint(4) NOT NULL DEFAULT '0' AFTER `anonymous`");
BxDolMigrationsHelper::addColumn('bx_polls_entries', 'allow_write_in', "tinyint(4) NOT NULL DEFAULT '0' AFTER `multiple_answers`");
BxDolMigrationsHelper::addIndex('bx_polls_subentries', 'entry_order', ['entry_id', 'order']);

$oDb = BxDolDb::getInstance();
$oDb->query("INSERT INTO `sys_form_inputs`(`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_polls', 'bx_polls', 'multiple_answers', 1, '', 0, 'switcher', '_bx_polls_ballot_multiple_answers', '_bx_polls_ballot_multiple_answers', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object`='bx_polls' AND `name`='multiple_answers')");
$oDb->query("INSERT INTO `sys_form_inputs`(`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) SELECT 'bx_polls', 'bx_polls', 'allow_write_in', 1, '', 0, 'switcher', '_bx_polls_ballot_allow_write_in', '_bx_polls_ballot_allow_write_in', '', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object`='bx_polls' AND `name`='allow_write_in')");

// Move only the stock trailing fields, once. Leave customized forms in their chosen order.
if ((int)$oDb->getOne("SELECT COUNT(*) FROM `sys_form_display_inputs` WHERE `display_name`='bx_polls_entry_add' AND ((`input_name`='hidden_results' AND `order`=8) OR (`input_name`='location' AND `order`=9) OR (`input_name`='do_publish' AND `order`=10))") === 3)
    $oDb->query("UPDATE `sys_form_display_inputs` SET `order`=`order`+2 WHERE `display_name`='bx_polls_entry_add' AND `input_name` IN ('location','do_publish')");

$oDb->query("INSERT INTO `sys_form_display_inputs`(`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT `display_name`, 'multiple_answers', `visible_for_levels`, `active`, `order`+1 FROM `sys_form_display_inputs` WHERE `display_name`='bx_polls_entry_add' AND `input_name`='hidden_results' AND NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name`='bx_polls_entry_add' AND `input_name`='multiple_answers')");
$oDb->query("INSERT INTO `sys_form_display_inputs`(`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) SELECT `display_name`, 'allow_write_in', `visible_for_levels`, `active`, `order`+2 FROM `sys_form_display_inputs` WHERE `display_name`='bx_polls_entry_add' AND `input_name`='hidden_results' AND NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name`='bx_polls_entry_add' AND `input_name`='allow_write_in')");
