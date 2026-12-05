-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Discussions overview (/discussions): the section's root overview page with Featured discussions, My discussions
-- (Created / Commented switcher), Categories, and Recently updated discussions. Adds "Overview" as the first item of
-- bx_forum_submenu and points shipped Discussions links (sys_profile_stats, sys_site, sys_homepage) to it.
INSERT INTO `sys_objects_page` (`object`, `uri`, `title_system`, `title`, `module`, `cover`, `cover_image`, `type_id`, `layout_id`, `submenu`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `inj_head`, `inj_footer`, `sticky_columns`, `deletable`, `override_class_name`, `override_class_file`)
SELECT 'bx_forum_overview', 'discussions', '_bx_forum_page_title_sys_overview', '_bx_forum_page_title_overview', 'bx_forum', NULL, NULL, 1, 5, '', 2147483647, 1, 'page.php?i=discussions', '', '', '', 0, 1, '', '', 0, 0, 'BxForumPageBrowse', 'modules/boonex/forum/classes/BxForumPageBrowse.php' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object` = 'bx_forum_overview' OR `uri` = 'discussions');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `async`, `cache_lifetime`, `submenu`, `tabs`, `hidden_on`, `visible_for_levels`, `type`, `content`, `help`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_forum_overview', 1, 'bx_forum', '', '_bx_forum_page_block_title_featured_entries', 11, 0, NULL, '', 0, '', 2147483647, 'service', 'a:3:{s:6:"module";s:8:"bx_forum";s:6:"method";s:15:"browse_featured";s:6:"params";a:5:{i:0;s:8:"showcase";i:1;b:0;i:2;b:0;i:3;b:0;i:4;a:1:{s:8:"per_page";i:6;}}}', NULL, 0, 1, 1, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `title` = '_bx_forum_page_block_title_featured_entries');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `async`, `cache_lifetime`, `submenu`, `tabs`, `hidden_on`, `visible_for_levels`, `type`, `content`, `help`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_forum_overview', 1, 'bx_forum', '', '_bx_forum_page_block_title_my_discussions', 11, 0, NULL, '', 1, '', 2147483646, 'service', 'a:3:{s:6:"module";s:8:"bx_forum";s:6:"method";s:9:"browse_my";s:6:"params";a:1:{i:0;a:1:{s:8:"per_page";i:6;}}}', NULL, 0, 1, 1, 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `title` = '_bx_forum_page_block_title_my_discussions');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `async`, `cache_lifetime`, `submenu`, `tabs`, `hidden_on`, `visible_for_levels`, `type`, `content`, `help`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_forum_overview', 1, 'bx_forum', '', '_bx_forum_page_block_title_cats', 11, 0, NULL, '', 0, '', 2147483647, 'menu', 'bx_forum_categories', NULL, 0, 1, 1, 3 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `title` = '_bx_forum_page_block_title_cats');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `async`, `cache_lifetime`, `submenu`, `tabs`, `hidden_on`, `visible_for_levels`, `type`, `content`, `help`, `deletable`, `copyable`, `active`, `order`)
SELECT 'bx_forum_overview', 1, 'bx_forum', '', '_bx_forum_page_block_title_recently_updated_entries', 11, 0, NULL, '', 0, '', 2147483647, 'service', 'a:3:{s:6:"module";s:8:"bx_forum";s:6:"method";s:14:"browse_updated";s:6:"params";a:5:{i:0;s:8:"extended";i:1;b:1;i:2;b:0;i:3;b:0;i:4;a:1:{s:8:"per_page";i:6;}}}', NULL, 0, 1, 1, 4 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `title` = '_bx_forum_page_block_title_recently_updated_entries');

INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'bx_forum_submenu', 'bx_forum', 'discussions-overview', '_bx_forum_menu_item_title_system_entries_overview', '_bx_forum_menu_item_title_entries_overview', 'page.php?i=discussions', '', '', '', '', 2147483647, 1, 1, 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_submenu' AND `name` = 'discussions-overview');

-- Only links that still have the shipped value change.
UPDATE `sys_menu_items` SET `link` = 'page.php?i=discussions' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_forum' AND `name` = 'profile-stats-my-forum' AND `link` = 'page.php?i=discussions-author&profile_id={member_id}';
UPDATE `sys_menu_items` SET `link` = 'page.php?i=discussions' WHERE `set_name` = 'sys_site' AND `module` = 'bx_forum' AND `name` = 'discussions-home' AND `link` = 'page.php?i=discussions-home';
UPDATE `sys_menu_items` SET `link` = 'page.php?i=discussions' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_forum' AND `name` = 'discussions-home' AND `link` = 'page.php?i=discussions-home';
