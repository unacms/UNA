-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

INSERT INTO `sys_form_inputs`(`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`)
SELECT 'bx_posts', 'bx_posts', 'is_sensitive', '1', '', 0, 'checkbox', '_sys_content_warning', '_sys_content_warning', '', 0, 0, 0, '', '', '', '', '', '', 'Int', '', 1, 0
WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_posts' AND `name` = 'is_sensitive');

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'bx_posts_entry_add', 'is_sensitive', 192, 1, COALESCE((SELECT `order` FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_posts_entry_add' AND `input_name` = 'cf' LIMIT 1), 16)
WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_posts_entry_add' AND `input_name` = 'is_sensitive');

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'bx_posts_entry_edit', 'is_sensitive', 192, 1, COALESCE((SELECT `order` FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_posts_entry_edit' AND `input_name` = 'cf' LIMIT 1), 17)
WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_posts_entry_edit' AND `input_name` = 'is_sensitive');
