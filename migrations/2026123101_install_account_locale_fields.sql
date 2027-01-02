-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

INSERT IGNORE INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) VALUES
('sys_account', 'system', 'preferred_language', '', '', 0, 'select', '_sys_form_account_input_preferred_language', '_sys_form_account_input_preferred_language', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0),
('sys_account', 'system', 'preferred_timezone', '', '', 0, 'select', '_sys_form_account_input_preferred_timezone', '_sys_form_account_input_preferred_timezone', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0);

-- Move Submit only on the untouched two-field display.
UPDATE `sys_form_display_inputs` AS `submit`
INNER JOIN `sys_form_display_inputs` AS `account_name`
    ON `account_name`.`display_name` = `submit`.`display_name` AND `account_name`.`input_name` = 'name' AND `account_name`.`order` = 1
LEFT JOIN `sys_form_display_inputs` AS `other`
    ON `other`.`display_name` = `submit`.`display_name` AND `other`.`input_name` NOT IN ('name', 'do_submit')
SET `submit`.`order` = 4
WHERE `submit`.`display_name` = 'sys_account_settings_info' AND `submit`.`input_name` = 'do_submit'
    AND `submit`.`order` = 2 AND `other`.`id` IS NULL;

INSERT IGNORE INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) VALUES
('sys_account_settings_info', 'preferred_language', 2147483647, 1, 2),
('sys_account_settings_info', 'preferred_timezone', 2147483647, 1, 3);
