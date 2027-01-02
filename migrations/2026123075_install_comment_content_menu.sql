-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Start with the site's existing delete action visibility. Respect removed actions and later edits.
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT `set_name`, `module`, 'item-delete-content', '_sys_cmts_delete_content', '_sys_cmts_delete_content', 'javascript:void(0)', 'javascript:{js_object}.cmtRemove(this, {content_id}, true)', '_self', 'eraser', '', `visible_for_levels`, `active`, 0, `order`
FROM `sys_menu_items`
WHERE `set_name`='sys_cmts_item_manage' AND `module`='system' AND `name`='item-delete'
AND NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name`='sys_cmts_item_manage' AND `name`='item-delete-content')
ORDER BY `id` LIMIT 1;
