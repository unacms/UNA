-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Tasks: the forms that #6731 and #6750 (budget in points, usage rates) and #6648 (fields for every
-- level) changed in install.sql without a migration. Rows change only while they have their old values.

-- FORMS: budget, an amount in hours or in points
UPDATE `sys_form_inputs` SET `required` = 0, `checker_func` = '', `checker_error` = '' WHERE `object` = 'bx_tasks_budget' AND `name` = 'value' AND `required` = 1 AND `checker_func` = 'avail';

INSERT IGNORE INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) VALUES
('bx_tasks_budget', 'bx_tasks', 'points', '', '', 0, 'text', '_bx_tasks_form_budget_input_sys_points', '_bx_tasks_form_budget_input_points', '_bx_tasks_form_budget_input_points_info', 0, 0, 0, '', '', '', '', '', '', 'Float', '', 1, 0);

UPDATE `sys_form_display_inputs` SET `order` = 6 WHERE `display_name` IN ('bx_tasks_budget_add', 'bx_tasks_budget_edit') AND `input_name` = 'cancel' AND `order` = 5;
UPDATE `sys_form_display_inputs` SET `order` = 5 WHERE `display_name` IN ('bx_tasks_budget_add', 'bx_tasks_budget_edit') AND `input_name` = 'submit' AND `order` = 4;
UPDATE `sys_form_display_inputs` SET `order` = 4 WHERE `display_name` IN ('bx_tasks_budget_add', 'bx_tasks_budget_edit') AND `input_name` = 'controls' AND `order` = 3;
UPDATE `sys_form_display_inputs` SET `order` = 3 WHERE `display_name` IN ('bx_tasks_budget_add', 'bx_tasks_budget_edit') AND `input_name` = 'text' AND `order` = 2;

INSERT IGNORE INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) VALUES
('bx_tasks_budget_add', 'points', 2147483647, 1, 2),
('bx_tasks_budget_edit', 'points', 2147483647, 1, 2);

-- FORMS: rate
INSERT IGNORE INTO `sys_objects_form` (`object`, `module`, `title`, `action`, `form_attrs`, `submit_name`, `table`, `key`, `uri`, `uri_title`, `params`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_tasks_rate', 'bx_tasks', '_bx_tasks_form_rate', '', '', 'submit', 'bx_tasks_budget_usage_rates', 'id', '', '', '', 0, 1, 'BxTasksFormRate', 'modules/boonex/tasks/classes/BxTasksFormRate.php');

INSERT IGNORE INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`) VALUES
('bx_tasks_rate_add', 'bx_tasks', 'bx_tasks_rate', '_bx_tasks_form_display_rate_add', 0),
('bx_tasks_rate_edit', 'bx_tasks', 'bx_tasks_rate', '_bx_tasks_form_display_rate_edit', 0);

INSERT IGNORE INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) VALUES
('bx_tasks_rate', 'bx_tasks', 'profile_id', '', '', 0, 'custom', '_bx_tasks_form_rate_input_sys_profile_id', '_bx_tasks_form_rate_input_profile_id', '', 1, 0, 0, '', '', '', 'Avail', '', '_bx_tasks_form_import_input_err', 'Int', '', 1, 0),
('bx_tasks_rate', 'bx_tasks', 'rate', '1.0', '', 0, 'text', '_bx_tasks_form_rate_input_sys_rate', '_bx_tasks_form_rate_input_points', '_bx_tasks_form_rate_input_points_info', 1, 0, 0, '', '', '', 'Avail', '', '_bx_tasks_form_import_input_err', 'Float', '', 1, 0),
('bx_tasks_rate', 'bx_tasks', 'submit', '_bx_tasks_form_rate_input_submit', '', 0, 'submit', '_bx_tasks_form_rate_input_sys_submit', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0),
('bx_tasks_rate', 'bx_tasks', 'cancel', '_bx_tasks_form_rate_input_cancel', '', 0, 'button', '_bx_tasks_form_rate_input_sys_cancel', '', '', 0, 0, 0, 'a:2:{s:7:"onclick";s:45:"$(''.bx-popup-applied:visible'').dolPopupHide()";s:5:"class";s:22:"bx-def-margin-sec-left";}', '', '', '', '', '', '', '', 1, 0),
('bx_tasks_rate', 'bx_tasks', 'controls', '', 'submit,cancel', 0, 'input_set', '_bx_tasks_form_rate_input_sys_controls', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0);

INSERT IGNORE INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) VALUES
('bx_tasks_rate_add', 'profile_id', 2147483647, 1, 1),
('bx_tasks_rate_add', 'rate', 2147483647, 1, 2),
('bx_tasks_rate_add', 'controls', 2147483647, 1, 3),
('bx_tasks_rate_add', 'submit', 2147483647, 1, 4),
('bx_tasks_rate_add', 'cancel', 2147483647, 1, 5),
('bx_tasks_rate_edit', 'profile_id', 2147483647, 1, 1),
('bx_tasks_rate_edit', 'rate', 2147483647, 1, 2),
('bx_tasks_rate_edit', 'controls', 2147483647, 1, 3),
('bx_tasks_rate_edit', 'submit', 2147483647, 1, 4),
('bx_tasks_rate_edit', 'cancel', 2147483647, 1, 5);

-- FORMS: entry, members, due date and state for every level (#6648), not for administrators and moderators only
UPDATE `sys_form_display_inputs` SET `visible_for_levels` = 2147483647 WHERE `visible_for_levels` = 192 AND (
    (`display_name` = 'bx_tasks_entry_add' AND `input_name` IN ('initial_members', 'due_date', 'state')) OR
    (`display_name` = 'bx_tasks_entry_edit' AND `input_name` IN ('initial_members', 'due_date')) OR
    (`display_name` = 'bx_tasks_entry_edit_due_date' AND `input_name` = 'due_date') OR
    (`display_name` = 'bx_tasks_entry_view' AND `input_name` = 'due_date'));
