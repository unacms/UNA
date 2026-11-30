-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Views: the apps draw a content page's views now (TemplViewServices, the `views` element), so the views item of
-- the content pages' actions menus is on for the apps where the site shows it. A site that turned it off keeps it off
-- only on the site; an item already on for the apps is left as it is.
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_ads_view_actions' AND `module` = 'bx_ads' AND `name` = 'view' AND `active_api` = 0;
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_channels_view_actions_all' AND `module` = 'bx_channels' AND `name` = 'view' AND `active_api` = 0;
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_courses_view_actions_all' AND `module` = 'bx_courses' AND `name` = 'view' AND `active_api` = 0;
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_events_view_actions_all' AND `module` = 'bx_events' AND `name` = 'view' AND `active_api` = 0;
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_groups_view_actions_all' AND `module` = 'bx_groups' AND `name` = 'view' AND `active_api` = 0;
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_jobs_view_actions_all' AND `module` = 'bx_jobs' AND `name` = 'view' AND `active_api` = 0;
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_posts_view_actions' AND `module` = 'bx_posts' AND `name` = 'view' AND `active_api` = 0;
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_tasks_view_actions' AND `module` = 'bx_tasks' AND `name` = 'view' AND `active_api` = 0;
