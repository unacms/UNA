-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Courses: the privacy object of the "Who can complete" field (Ticket #7155).
INSERT INTO `sys_objects_privacy` (`object`, `module`, `action`, `title`, `default_group`, `spaces`, `table`, `table_field_id`, `table_field_author`, `override_class_name`, `override_class_file`)
SELECT 'bx_courses_allow_pass_to', 'bx_courses', 'pass', '_bx_courses_form_profile_input_allow_pass_to', 'p', '', 'bx_courses_data', 'id', 'author', 'BxCoursesPrivacyPass', 'modules/boonex/courses/classes/BxCoursesPrivacyPass.php' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_privacy` WHERE `object` = 'bx_courses_allow_pass_to');
