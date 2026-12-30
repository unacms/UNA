-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Courses: the "Who can complete" field (Ticket #7155).

-- The posting privacy of a new course is the participants now, as in the install SQL. A value the
-- site has chosen stays.
UPDATE `sys_form_inputs` SET `value` = 'p' WHERE `object` = 'bx_course' AND `name` = 'allow_post_to' AND `value` = '3';

INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`)
SELECT 'bx_course', 'bx_courses', 'allow_pass_to', 'p', '', 0, 'custom', '_bx_courses_form_profile_input_sys_allow_pass_to', '_bx_courses_form_profile_input_allow_pass_to', '', 0, 0, 0, '', '', '', '', '', '', '', '', 1, 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_form_inputs` WHERE `object` = 'bx_course' AND `name` = 'allow_pass_to');

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'bx_course_add', 'allow_pass_to', 2147483647, 1, 9 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_course_add' AND `input_name` = 'allow_pass_to');

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'bx_course_edit', 'allow_pass_to', 2147483647, 1, 8 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name` = 'bx_course_edit' AND `input_name` = 'allow_pass_to');

-- The inputs that follow the new one move one place down, as in the install SQL. A site that has
-- arranged the form itself keeps its order.
UPDATE `sys_form_display_inputs` SET `order` = 11 WHERE `display_name` = 'bx_course_add' AND `input_name` = 'do_submit' AND `order` = 10;
UPDATE `sys_form_display_inputs` SET `order` = 10 WHERE `display_name` = 'bx_course_add' AND `input_name` = 'cf' AND `order` = 9;
UPDATE `sys_form_display_inputs` SET `order` = 12 WHERE `display_name` = 'bx_course_edit' AND `input_name` = 'do_cancel' AND `order` = 11;
UPDATE `sys_form_display_inputs` SET `order` = 11 WHERE `display_name` = 'bx_course_edit' AND `input_name` = 'do_submit' AND `order` = 10;
UPDATE `sys_form_display_inputs` SET `order` = 10 WHERE `display_name` = 'bx_course_edit' AND `input_name` = 'controls' AND `order` = 9;
UPDATE `sys_form_display_inputs` SET `order` = 9 WHERE `display_name` = 'bx_course_edit' AND `input_name` = 'cf' AND `order` = 8;
