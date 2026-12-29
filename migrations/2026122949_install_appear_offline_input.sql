-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

INSERT IGNORE INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) VALUES
('sys_account', 'system', 'appear_offline', '1', '', 0, 'switcher', '_sys_form_account_input_appear_offline', '_sys_form_account_input_appear_offline', '', 0, 0, 0, '', '', '', '', '', '', 'Int', '', 1, 0);

-- Move the stock submit button only when the switch is missing.
UPDATE `sys_form_display_inputs` AS d
LEFT JOIN `sys_form_display_inputs` AS existing
    ON existing.`display_name` = d.`display_name` AND existing.`input_name` = 'appear_offline'
SET d.`order` = 3
WHERE d.`display_name` = 'sys_account_settings_info' AND d.`input_name` = 'do_submit'
    AND d.`order` = 2 AND existing.`id` IS NULL;

INSERT IGNORE INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
VALUES ('sys_account_settings_info', 'appear_offline', 2147483647, 1, 2);
