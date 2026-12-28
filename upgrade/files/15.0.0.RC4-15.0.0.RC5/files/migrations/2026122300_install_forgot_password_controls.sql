-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Reset password form: "Send reset link" is its own submit button, the new password form keeps
-- the general "Submit" one (#7339).

UPDATE `sys_objects_form`
SET `submit_name` = 'a:2:{i:0;s:7:"do_send";i:1;s:9:"do_submit";}'
WHERE `object` = 'sys_forgot_password' AND `submit_name` = 'do_submit';

INSERT IGNORE INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`)
VALUES ('sys_forgot_password', 'system', 'do_send', '_sys_form_forgot_password_input_send', '', 0, 'submit', '_sys_form_forgot_password_input_caption_system_do_send', '', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0);

UPDATE `sys_form_display_inputs`
SET `input_name` = 'do_send'
WHERE `display_name` = 'sys_forgot_password' AND `input_name` = 'do_submit';
