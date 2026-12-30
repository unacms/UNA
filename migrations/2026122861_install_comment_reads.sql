-- UNA-Migration-Scope: install
-- UNA-Migration-Min-System-Version: 15.0.0-RC5
CREATE TABLE IF NOT EXISTS `sys_cmts_reads` (
  `account_id` int unsigned NOT NULL,
  `system_id` int unsigned NOT NULL,
  `object_id` int unsigned NOT NULL,
  `comment_id` int unsigned NOT NULL,
  PRIMARY KEY (`account_id`, `system_id`, `object_id`),
  KEY `thread` (`system_id`, `object_id`)
);

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `active`, `copyable`, `editable`, `order`)
SELECT 'sys_cmts_item_meta', 'system', 'unread-comment', '_sys_menu_item_title_unread_comment', '_cmt_badge_new', '', '', '', '', '', '', 0, 2147483646, 0, 0, 1, 4
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_cmts_item_meta' AND `name` = 'unread-comment');
