-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Discussions overview & categories in the apps:
-- 1. Ensure renamed Overview submenu item ('discussions') stays active_api = 1.
-- 2. Configure 'bx_forum_categories_hor' with {"view":"horizontal"} and enable it on overview, home, and category pages.
-- 3. Remove redundant use_as_menu dropdown config from bx_forum_home left-column Categories now that horizontal Categories renders above the list.

UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_forum_submenu' AND `module` = 'bx_forum' AND `name` = 'discussions' AND `active_api` = 0;

UPDATE `sys_objects_menu` SET `config_api` = '{"view":"horizontal"}' WHERE `object` = 'bx_forum_categories_hor' AND `config_api` = '';

UPDATE `sys_pages_blocks` SET `config_api` = '' WHERE `object` = 'bx_forum_home' AND `module` = 'bx_forum' AND `type` = 'menu' AND `content` = 'bx_forum_categories' AND `config_api` = '{"use_as_menu": true}';

UPDATE `sys_pages_blocks` SET `active_api` = 1 WHERE `object` IN ('bx_forum_overview', 'bx_forum_home', 'bx_forum_category') AND `module` = 'bx_forum' AND `type` = 'menu' AND `content` = 'bx_forum_categories_hor' AND `active_api` = 0;
