-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Feed: a post seen in the feed always counts a view now (recorded in batches after it was on screen),
-- so the option that counted feed views while rendering is gone.
DELETE FROM `sys_options` WHERE `name` = 'bx_timeline_enable_count_all_views';
