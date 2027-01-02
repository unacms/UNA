
-- SETTINGS
SET @iTypeId = (SELECT `ID` FROM `sys_options_types` WHERE `name` = 'bx_notes' LIMIT 1);
DELETE FROM `sys_options` WHERE `category_id` IN (SELECT `ID` FROM `sys_options_categories` WHERE `type_id` = @iTypeId);
DELETE FROM `sys_options_categories` WHERE `type_id` = @iTypeId;
DELETE FROM `sys_options_types` WHERE `id` = @iTypeId;

-- PAGES
DELETE FROM `sys_pages_blocks` WHERE `module` = 'bx_notes' OR `object` IN (SELECT `object` FROM `sys_objects_page` WHERE `module` = 'bx_notes');
DELETE FROM `sys_objects_page` WHERE `module` = 'bx_notes';

-- MENU
DELETE FROM `sys_objects_menu` WHERE `module` = 'bx_notes';
DELETE FROM `sys_menu_items` WHERE `module` = 'bx_notes' OR `set_name` IN (SELECT `set_name` FROM `sys_menu_sets` WHERE `module` = 'bx_notes');
DELETE FROM `sys_menu_sets` WHERE `module` = 'bx_notes';

-- PRIVACY
DELETE FROM `sys_objects_privacy` WHERE `object` IN ('bx_notes_allow_view_to', 'bx_notes_allow_view_favorite_list');

-- ACL
DELETE `sys_acl_actions`, `sys_acl_matrix` FROM `sys_acl_actions`, `sys_acl_matrix` WHERE `sys_acl_matrix`.`IDAction` = `sys_acl_actions`.`ID` AND `sys_acl_actions`.`Module` = 'bx_notes';
DELETE FROM `sys_acl_actions` WHERE `Module` = 'bx_notes';

-- SEARCH
DELETE FROM `sys_objects_search` WHERE `ObjectName` IN ('bx_notes', 'bx_notes_cmts');

-- METATAGS
DELETE FROM `sys_objects_metatags` WHERE `object` = 'bx_notes';

-- CATEGORY
DELETE FROM `sys_objects_category` WHERE `object` = 'bx_notes_cats';

-- STATS
DELETE FROM `sys_statistics` WHERE `name` = 'bx_notes';

-- CHARTS
DELETE FROM `sys_objects_chart` WHERE `object` IN ('bx_notes_growth', 'bx_notes_growth_speed');

-- GRIDS
DELETE FROM `sys_objects_grid` WHERE `object` IN ('bx_notes_administration', 'bx_notes_common');
DELETE FROM `sys_grid_fields` WHERE `object` IN ('bx_notes_administration', 'bx_notes_common');
DELETE FROM `sys_grid_actions` WHERE `object` IN ('bx_notes_administration', 'bx_notes_common');

-- UPLOADERS
DELETE FROM `sys_objects_uploader` WHERE `object` IN ('bx_notes_files_html5', 'bx_notes_html5', 'bx_notes_photos_html5', 'bx_notes_record_video', 'bx_notes_sounds_html5', 'bx_notes_videos_html5', 'bx_notes_videos_record_video');

-- ALERTS
SET @iHandler := (SELECT `id` FROM `sys_alerts_handlers` WHERE `name` = 'bx_notes' LIMIT 1);
DELETE FROM `sys_alerts` WHERE `handler_id` = @iHandler;
DELETE FROM `sys_alerts_handlers` WHERE `id` = @iHandler;

-- CRON
DELETE FROM `sys_cron_jobs` WHERE `name` = 'bx_notes_publishing';
