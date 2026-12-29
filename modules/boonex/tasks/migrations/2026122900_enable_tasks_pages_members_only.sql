-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Tasks: the pages that manage tasks are for members now, as in the install SQL. The levels a site
-- has chosen for itself stay.
UPDATE `sys_objects_page` SET `visible_for_levels` = 2147483646 WHERE `object` = 'bx_tasks_context_pre_values' AND `visible_for_levels` = 2147483647;

UPDATE `sys_objects_page` SET `visible_for_levels` = 2147483646 WHERE `object` = 'bx_tasks_context_settings' AND `visible_for_levels` = 2147483647;

UPDATE `sys_objects_page` SET `visible_for_levels` = 2147483646 WHERE `object` = 'bx_tasks_manage' AND `visible_for_levels` = 2147483647;

UPDATE `sys_objects_page` SET `visible_for_levels` = 2147483646 WHERE `object` = 'bx_tasks_time_manage' AND `visible_for_levels` = 2147483647;
