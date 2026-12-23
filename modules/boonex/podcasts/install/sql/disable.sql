
-- SETTINGS
SET @iTypeId = (SELECT `ID` FROM `sys_options_types` WHERE `name` = 'bx_podcasts' LIMIT 1);
SET @iCategId = (SELECT `ID` FROM `sys_options_categories` WHERE `type_id` = @iTypeId LIMIT 1);
DELETE FROM `sys_options` WHERE `category_id` = @iCategId;
DELETE FROM `sys_options_categories` WHERE `type_id` = @iTypeId;
DELETE FROM `sys_options_types` WHERE `id` = @iTypeId;


-- PAGES
DELETE FROM `sys_objects_page` WHERE `module` = 'bx_podcasts';
DELETE FROM `sys_pages_blocks` WHERE `module` = 'bx_podcasts' OR `object` IN('bx_podcasts_create_entry', 'bx_podcasts_edit_entry', 'bx_podcasts_add_images', 'bx_podcasts_delete_entry', 'bx_podcasts_view_entry', 'bx_podcasts_view_entry_comments', 'bx_podcasts_home', 'bx_podcasts_popular', 'bx_podcasts_top', 'bx_podcasts_updated', 'bx_podcasts_author', 'bx_podcasts_view_media', 'bx_podcasts_popular_media', 'bx_podcasts_top_media', 'bx_podcasts_context', 'bx_podcasts_search', 'bx_podcasts_manage');


-- MENU
DELETE FROM `sys_objects_menu` WHERE `module` = 'bx_podcasts';
DELETE FROM `sys_menu_sets` WHERE `module` = 'bx_podcasts';
DELETE FROM `sys_menu_items` WHERE `module` = 'bx_podcasts' OR `set_name` IN('bx_podcasts_view', 'bx_podcasts_view_actions', 'bx_podcasts_view_media', 'bx_podcasts_view_actions_media', 'bx_podcasts_view_actions_media_unit', 'bx_podcasts_submenu', 'bx_podcasts_view_submenu', 'bx_podcasts_snippet_meta', 'bx_podcasts_menu_manage_tools', 'bx_podcasts_my');


-- PRIVACY 
DELETE FROM `sys_objects_privacy` WHERE `object` IN ('bx_podcasts_allow_view_to', 'bx_podcasts_allow_view_favorite_list');


-- ACL
DELETE `sys_acl_actions`, `sys_acl_matrix` FROM `sys_acl_actions`, `sys_acl_matrix` WHERE `sys_acl_matrix`.`IDAction` = `sys_acl_actions`.`ID` AND `sys_acl_actions`.`Module` = 'bx_podcasts';
DELETE FROM `sys_acl_actions` WHERE `Module` = 'bx_podcasts';


-- SEARCH
DELETE FROM `sys_objects_search` WHERE `ObjectName` IN ('bx_podcasts', 'bx_podcasts_cmts', 'bx_podcasts_media', 'bx_podcasts_media_camera', 'bx_podcasts_media_cmts');


-- METATAGS
DELETE FROM `sys_objects_metatags` WHERE `object` IN('bx_podcasts', 'bx_podcasts_media', 'bx_podcasts_media_camera');


-- STATS
DELETE FROM `sys_statistics` WHERE `name` LIKE 'bx_podcasts%';


-- CHARTS
DELETE FROM `sys_objects_chart` WHERE `object` LIKE 'bx_podcasts%';


-- GRIDS
DELETE FROM `sys_objects_grid` WHERE `object` IN ('bx_podcasts_administration', 'bx_podcasts_common');
DELETE FROM `sys_grid_fields` WHERE `object` IN ('bx_podcasts_administration', 'bx_podcasts_common');
DELETE FROM `sys_grid_actions` WHERE `object` IN ('bx_podcasts_administration', 'bx_podcasts_common');


-- UPLOADERS
DELETE FROM `sys_objects_uploader` WHERE `object` IN('bx_podcasts_html5', 'bx_podcasts_crop', 'bx_podcasts_record_video');


-- ALERTS
SET @iHandler := (SELECT `id` FROM `sys_alerts_handlers` WHERE `name` = 'bx_podcasts' LIMIT 1);
DELETE FROM `sys_alerts` WHERE `handler_id` = @iHandler;
DELETE FROM `sys_alerts_handlers` WHERE `id` = @iHandler;


-- CRON
DELETE FROM `sys_cron_jobs` WHERE `name` = 'bx_podcasts_import';
