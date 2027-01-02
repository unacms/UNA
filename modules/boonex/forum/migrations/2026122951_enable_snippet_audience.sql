-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `active`, `copyable`, `editable`, `order`)
SELECT 'bx_forum_snippet_meta_main', 'bx_forum', 'audience', '_sys_menu_item_title_system_privacy', '_sys_menu_item_title_privacy', '', '', '', '', '', 0, 0, 1,
    (SELECT COALESCE(MAX(`order`), 0) + 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_snippet_meta_main')
FROM `sys_menu_sets` WHERE `set_name` = 'bx_forum_snippet_meta_main' AND `module` = 'bx_forum'
AND NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_forum_snippet_meta_main' AND `name` = 'audience');
