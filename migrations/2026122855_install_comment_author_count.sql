-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `active`, `copyable`, `editable`, `order`)
SELECT 'sys_cmts_item_meta', 'system', 'author-comments', '_sys_menu_item_title_cmt_author_comments', '_sys_menu_item_title_cmt_author_comments', '', '', '', '', '', '', 0, 2147483647, 0, 0, 1, 4
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name`='sys_cmts_item_meta' AND `name`='author-comments');
