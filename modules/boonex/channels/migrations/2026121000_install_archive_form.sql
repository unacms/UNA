-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Archive a context (#6035): the "Edit Status" form with the "Active" switcher.
INSERT IGNORE INTO `sys_form_displays`(`object`, `display_name`, `module`, `view_mode`, `title`) VALUES
('bx_channel', 'bx_channel_edit_status', 'bx_channels', 0, '_bx_channels_form_profile_display_edit_status');

INSERT IGNORE INTO `sys_form_inputs`(`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`) VALUES
('bx_channel', 'bx_channels', 'status', 1, '', 1, 'switcher', '_bx_channels_form_profile_input_sys_status', '_bx_channels_form_profile_input_status', '_bx_channels_form_profile_input_status_inf', 0, 0, 0, '', '', '', '', '', '', 'Xss', '', 1, 0);

INSERT IGNORE INTO `sys_form_display_inputs`(`display_name`, `input_name`, `visible_for_levels`, `active`, `order`) VALUES
('bx_channel_edit_status', 'status', 2147483647, 1, 1),
('bx_channel_edit_status', 'do_submit', 2147483647, 1, 2);
