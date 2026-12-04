-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Connections overview (network): the section's own page, with short previews of its lists (friend requests,
-- invitations, friend suggestions); requests and invitations are left out when they have nothing, suggestions say why. "Overview" opens the section's menu, and the
-- Connections links (home menu, apps menu, the apps' Friends tab) open it in place of one of its lists.
INSERT INTO `sys_objects_page` (`object`, `uri`, `title_system`, `title`, `module`, `cover`, `layout_id`, `submenu`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`, `sticky_columns`)
SELECT 'sys_con_network', 'network', '_sys_page_title_system_con_network', '_sys_page_title_con_network', 'system', 1, 5, '', 2147483646, 1, 'page.php?i=network', '', '', '', 0, 1, 0, 'BxTemplPageConnections', '', 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object` = 'sys_con_network' OR `uri` = 'network');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_con_network', 1, 'system', '', '_sys_page_block_title_con_friend_requests', 11, 0, 0, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:22:"browse_friend_requests";s:6:"params";a:2:{i:0;s:12:"{profile_id}";i:1;a:1:{s:6:"params";a:1:{s:8:"per_page";i:6;}}}s:5:"class";s:20:"TemplServiceProfiles";}', 0, 0, 1, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_con_network' AND `module` = 'system' AND `title` = '_sys_page_block_title_con_friend_requests');
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_con_network', 1, 'system', '', '_sys_page_block_title_invitations', 11, 0, 0, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:18:"browse_invitations";s:6:"params";a:2:{i:0;s:12:"{profile_id}";i:1;a:1:{s:6:"params";a:1:{s:8:"per_page";i:6;}}}s:5:"class";s:20:"TemplServiceProfiles";}', 0, 0, 1, 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_con_network' AND `module` = 'system' AND `title` = '_sys_page_block_title_invitations');
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_con_network', 1, 'system', '', '_sys_page_block_title_recom_friends', 11, 0, 0, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:30:"browse_recommendations_friends";s:6:"params";a:2:{i:0;s:12:"{profile_id}";i:1;a:2:{s:8:"per_page";i:6;s:11:"empty_state";b:1;}}s:5:"class";s:20:"TemplServiceProfiles";}', 0, 0, 1, 3 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_con_network' AND `module` = 'system' AND `title` = '_sys_page_block_title_recom_friends');

INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `order`)
SELECT 'sys_con_submenu', 'system', 'network', '', '_sys_menu_item_title_con_network', 'page.php?i=network', '', '', 'layout-grid', '', '', 2147483646, '', 1, 1, 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_con_submenu' AND `name` = 'network');

-- Only links that still have the shipped value change.
UPDATE `sys_menu_items` SET `link` = 'page.php?i=network' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'system' AND `name` = 'friend-suggestions' AND `link` = 'page.php?i=friend-suggestions';
UPDATE `sys_menu_items` SET `link` = 'page.php?i=network' WHERE `set_name` = 'sys_apps_menu' AND `module` = 'system' AND `name` = 'connections' AND `link` = 'page.php?i=friend-suggestions';
UPDATE `sys_menu_items` SET `link` = 'page.php?i=network' WHERE `set_name` = 'sys_tabbar' AND `module` = 'system' AND `name` = 'friends' AND `link` = 'page.php?i=friends';
