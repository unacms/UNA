-- SETTINGS
SET @iTypeId = (SELECT `ID` FROM `sys_options_types` WHERE `name` = 'bx_guides' LIMIT 1);
SET @iCategId = (SELECT `ID` FROM `sys_options_categories` WHERE `type_id` = @iTypeId LIMIT 1);
DELETE FROM `sys_options` WHERE `category_id` = @iCategId;
DELETE FROM `sys_options_categories` WHERE `type_id` = @iTypeId;
DELETE FROM `sys_options_types` WHERE `id` = @iTypeId;

-- PAGES
DELETE FROM `sys_objects_page` WHERE `module` = 'bx_guides';
DELETE FROM `sys_pages_blocks` WHERE `module` = 'bx_guides' OR `object` IN('bx_guides_create_entry', 'bx_guides_edit_entry', 'bx_guides_delete_entry', 'bx_guides_view_entry', 'bx_guides_view_entry_comments', 'bx_guides_home', 'bx_guides_popular', 'bx_guides_top', 'bx_guides_updated', 'bx_guides_author', 'bx_guides_context', 'bx_guides_search', 'bx_guides_manage');

-- MENU
DELETE FROM `sys_objects_menu` WHERE `module` = 'bx_guides';
DELETE FROM `sys_menu_sets` WHERE `module` = 'bx_guides';
DELETE FROM `sys_menu_items` WHERE `module` = 'bx_guides' OR `set_name` IN('bx_guides_entry_attachments', 'bx_guides_view', 'bx_guides_view_actions', 'bx_guides_submenu', 'bx_guides_view_submenu', 'bx_guides_snippet_meta', 'bx_guides_my', 'bx_guides_menu_manage_tools', 'bx_guides_categories');

-- PRIVACY
DELETE FROM `sys_objects_privacy` WHERE `object` IN ('bx_guides_allow_view_to', 'bx_guides_allow_view_favorite_list');

-- ACL
DELETE `sys_acl_actions`, `sys_acl_matrix` FROM `sys_acl_actions`, `sys_acl_matrix` WHERE `sys_acl_matrix`.`IDAction` = `sys_acl_actions`.`ID` AND `sys_acl_actions`.`Module` = 'bx_guides';
DELETE FROM `sys_acl_actions` WHERE `Module` = 'bx_guides';

-- SEARCH
DELETE FROM `sys_objects_search` WHERE `ObjectName` IN ('bx_guides', 'bx_guides_cmts');

-- METATAGS
DELETE FROM `sys_objects_metatags` WHERE `object` = 'bx_guides';

-- CATEGORY
DELETE FROM `sys_objects_category` WHERE `object` = 'bx_guides_cats';

-- STATS
DELETE FROM `sys_statistics` WHERE `name` LIKE 'bx_guides%';

-- CHARTS
DELETE FROM `sys_objects_chart` WHERE `object` LIKE 'bx_guides%';

-- GRIDS
DELETE FROM `sys_objects_grid` WHERE `object` IN ('bx_guides_administration', 'bx_guides_common');
DELETE FROM `sys_grid_fields` WHERE `object` IN ('bx_guides_administration', 'bx_guides_common');
DELETE FROM `sys_grid_actions` WHERE `object` IN ('bx_guides_administration', 'bx_guides_common');

-- UPLOADERS
DELETE FROM `sys_objects_uploader` WHERE `object` LIKE 'bx_guides_%';

-- ALERTS
SET @iHandler := (SELECT `id` FROM `sys_alerts_handlers` WHERE `name` = 'bx_guides' LIMIT 1);
DELETE FROM `sys_alerts` WHERE `handler_id` = @iHandler;
DELETE FROM `sys_alerts_handlers` WHERE `id` = @iHandler;

-- CRON
DELETE FROM `sys_cron_jobs` WHERE `name` LIKE 'bx_guides%';
