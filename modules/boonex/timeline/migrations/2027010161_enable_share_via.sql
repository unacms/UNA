-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'bx_timeline_menu_item_share', 'bx_timeline', 'item-share-via', '_bx_timeline_menu_item_title_item_share_via', '_bx_timeline_menu_item_title_item_share_via', 'javascript:void(0)', 'oBxDolPage.share(this, ''{content_url_encoded}'')', '_self', 'share-2', '', 2147483647, 1, 0, 6
FROM DUAL
WHERE EXISTS (SELECT 1 FROM `sys_menu_sets` WHERE `set_name`='bx_timeline_menu_item_share' AND `module`='bx_timeline')
  AND NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name`='bx_timeline_menu_item_share' AND `name`='item-share-via');
