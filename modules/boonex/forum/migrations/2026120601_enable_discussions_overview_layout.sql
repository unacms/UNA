-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Discussions overview & categories layout:
-- 1. Rename bx_forum_submenu Overview item from 'discussions-overview' to 'discussions' so BxBasePage selects it on /discussions.
-- 2. Register horizontal categories menu object 'bx_forum_categories_hor'.
-- 3. Move bx_forum_overview to 2-column layout (top_area_bar_left) with desktop-only left-column Categories and phone/tablet horizontal Categories.
-- 4. Align bx_forum_home and bx_forum_category with desktop-only left-column Categories and phone/tablet horizontal Categories.

SET @iForumOverviewExists = (SELECT COUNT(*) FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_submenu' AND `module` = 'bx_forum' AND `name` = 'discussions');
UPDATE `sys_menu_items` SET `name` = 'discussions' WHERE `set_name` = 'bx_forum_submenu' AND `module` = 'bx_forum' AND `name` = 'discussions-overview' AND @iForumOverviewExists = 0;
DELETE FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_submenu' AND `module` = 'bx_forum' AND `name` = 'discussions-overview' AND @iForumOverviewExists > 0;

INSERT IGNORE INTO `sys_objects_menu`(`object`, `title`, `set_name`, `module`, `template_id`, `deletable`, `active`, `override_class_name`, `override_class_file`) VALUES
('bx_forum_categories_hor', '_bx_forum_menu_title_categories_hor', '', 'bx_forum', 3, 0, 1, 'BxForumMenuCategories', 'modules/boonex/forum/classes/BxForumMenuCategories.php');

UPDATE `sys_objects_page` SET `layout_id` = 6 WHERE `object` = 'bx_forum_overview' AND `layout_id` = 5;

UPDATE `sys_pages_blocks` SET `cell_id` = 2, `designbox_id` = 13, `hidden_on` = '3', `order` = 0 WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `type` = 'menu' AND `content` = 'bx_forum_categories' AND `cell_id` = 1;
UPDATE `sys_pages_blocks` SET `cell_id` = 3, `order` = 1 WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `title` = '_bx_forum_page_block_title_featured_entries' AND `cell_id` = 1;
UPDATE `sys_pages_blocks` SET `cell_id` = 3, `order` = 2 WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `title` = '_bx_forum_page_block_title_my_discussions' AND `cell_id` = 1;
UPDATE `sys_pages_blocks` SET `cell_id` = 3, `order` = 3 WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `title` = '_bx_forum_page_block_title_recently_updated_entries' AND `cell_id` = 1;

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `async`, `cache_lifetime`, `submenu`, `tabs`, `hidden_on`, `visible_for_levels`, `type`, `content`, `help`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_forum_overview', 3, 'bx_forum', '_bx_forum_page_block_title_sys_cats_hor', '_bx_forum_page_block_title_cats', 13, 0, NULL, '', 0, '4', 2147483647, 'menu', 'bx_forum_categories_hor', NULL, 0, 1, 1, 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `type` = 'menu' AND `content` = 'bx_forum_categories_hor');

UPDATE `sys_pages_blocks` SET `hidden_on` = '3' WHERE `object` = 'bx_forum_home' AND `module` = 'bx_forum' AND `type` = 'menu' AND `content` = 'bx_forum_categories' AND `hidden_on` IN ('', '0');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `async`, `cache_lifetime`, `submenu`, `tabs`, `hidden_on`, `visible_for_levels`, `type`, `content`, `help`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_forum_home', 3, 'bx_forum', '_bx_forum_page_block_title_sys_cats_hor', '_bx_forum_page_block_title_cats', 13, 0, NULL, '', 0, '4', 2147483647, 'menu', 'bx_forum_categories_hor', NULL, 0, 1, 1, 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_forum_home' AND `module` = 'bx_forum' AND `type` = 'menu' AND `content` = 'bx_forum_categories_hor');

UPDATE `sys_pages_blocks` SET `designbox_id` = 13 WHERE `object` = 'bx_forum_category' AND `module` = 'bx_forum' AND `type` = 'menu' AND `content` = 'bx_forum_categories' AND `designbox_id` = 11;
UPDATE `sys_pages_blocks` SET `hidden_on` = '3' WHERE `object` = 'bx_forum_category' AND `module` = 'bx_forum' AND `type` = 'menu' AND `content` = 'bx_forum_categories' AND `hidden_on` IN ('', '0');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `hidden_on`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_forum_category', 2, 'bx_forum', '_bx_forum_page_block_title_sys_cats_hor', '_bx_forum_page_block_title_cats', 13, '4', 2147483647, 'menu', 'bx_forum_categories_hor', 0, 1, 1, 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_forum_category' AND `module` = 'bx_forum' AND `type` = 'menu' AND `content` = 'bx_forum_categories_hor');
