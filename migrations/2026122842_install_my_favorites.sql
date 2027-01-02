-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
INSERT INTO `sys_objects_page` (`object`, `uri`, `title_system`, `title`, `module`, `cover`, `layout_id`, `submenu`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`, `sticky_columns`)
SELECT 'sys_favorites', 'favorites', '_sys_page_title_favorites', '_sys_page_title_favorites', 'system', 1, 5, '', 2147483646, 0, 'page.php?i=favorites', '', '', 'noindex,nofollow', 0, 0, 0, '', '', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object`='sys_favorites' OR `uri`='favorites');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_favorites', 1, 'system', '_sys_page_title_favorites', '_sys_page_title_favorites', 10, 0, 0, 2147483646, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:15:"browse_my_saved";s:6:"params";a:1:{i:0;a:1:{s:8:"per_page";i:3;}}s:5:"class";s:21:"TemplFavoriteServices";}', 0, 0, 1, 1 FROM DUAL
WHERE EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object`='sys_favorites' AND `uri`='favorites' AND `module`='system' AND `title_system`='_sys_page_title_favorites') AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object`='sys_favorites' AND `module`='system' AND `title_system`='_sys_page_title_favorites');

INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_profile_stats', 'system', 'favorites', '_sys_page_title_favorites', '_sys_page_title_favorites', 'page.php?i=favorites', '', '', 'bookmark', '', '', 2147483646, 1, 1, 2 FROM DUAL
WHERE EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object`='sys_favorites' AND `uri`='favorites' AND `module`='system' AND `title_system`='_sys_page_title_favorites') AND NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name`='sys_profile_stats' AND (`name`='favorites' OR `link`='page.php?i=favorites'));
