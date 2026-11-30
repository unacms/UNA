-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Views: the apps draw a content page's views now (TemplViewServices, the `views` element), so the views item of
-- the content pages' actions menus is on for the apps where the site shows it (the profile-like contexts, whose actions
-- the apps draw in the cover, keep theirs off until it has a place there). A site that turned it off keeps it off
-- only on the site; an item already on for the apps is left as it is.
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_ads_view_actions' AND `module` = 'bx_ads' AND `name` = 'view' AND `active_api` = 0;
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_posts_view_actions' AND `module` = 'bx_posts' AND `name` = 'view' AND `active_api` = 0;
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_tasks_view_actions' AND `module` = 'bx_tasks' AND `name` = 'view' AND `active_api` = 0;
