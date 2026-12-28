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

-- Carry across the visibility, position and enabled state of the old menu item.
UPDATE `sys_menu_items` AS old_item
LEFT JOIN `sys_menu_items` AS current_item ON current_item.`set_name` = old_item.`set_name` AND current_item.`name` = 'unread-comment'
SET old_item.`module` = 'system', old_item.`name` = 'unread-comment',
    old_item.`title_system` = '_sys_menu_item_title_unread_comment', old_item.`title` = '_cmt_badge_new', old_item.`editable` = 1
WHERE old_item.`set_name` = 'sys_cmts_item_meta' AND old_item.`module` = 'bx_new_comments' AND old_item.`name` = 'new-comment'
AND current_item.`id` IS NULL;

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `addon`, `submenu_object`, `submenu_popup`, `visible_for_levels`, `active`, `copyable`, `editable`, `order`)
SELECT 'sys_cmts_item_meta', 'system', 'unread-comment', '_sys_menu_item_title_unread_comment', '_cmt_badge_new', '', '', '', '', '', '', 0, 2147483646, 0, 0, 1, 4
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_cmts_item_meta' AND `name` = 'unread-comment');
