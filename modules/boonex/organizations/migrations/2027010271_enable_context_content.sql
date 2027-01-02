-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `icon`, `visible_for_levels`, `active`, `copyable`, `order`) SELECT 'bx_organizations_view_submenu', 'bx_organizations', 'manage-context-posts', '_sys_context_review_title', '_sys_context_review_title', 'page.php?i=manage-context-posts&profile_id={profile_id}', 'list-checks', 2147483646, 1, 0, 900 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_organizations_view_submenu' AND `name` = 'manage-context-posts');
