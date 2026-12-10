-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Archive a context (#6035): the "Edit Status" page and the "Archive" item of the actions menu.
INSERT IGNORE INTO `sys_objects_page`(`object`, `uri`, `title_system`, `title`, `module`, `layout_id`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`) VALUES
('bx_channels_edit_profile_status', 'edit-channel-profile-status', '_bx_channels_page_title_sys_edit_profile_status', '_bx_channels_page_title_edit_profile_status', 'bx_channels', 5, 2147483647, 1, 'page.php?i=edit-channel-profile-status', '', '', '', 0, 1, 0, 'BxCnlPageEntry', 'modules/boonex/channels/classes/BxCnlPageEntry.php');

INSERT INTO `sys_pages_blocks`(`object`, `cell_id`, `module`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `order`)
SELECT 'bx_channels_edit_profile_status', 1, 'bx_channels', '_bx_channels_page_block_title_edit_profile_status', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:11:"bx_channels";s:6:"method";s:18:"entity_edit_status";}', 0, 0, 0 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'bx_channels_edit_profile_status' AND `title` = '_bx_channels_page_block_title_edit_profile_status');

INSERT INTO `sys_menu_items`(`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'bx_channels_view_actions_more', 'bx_channels', 'edit-channel-profile-status', '_bx_channels_menu_item_title_system_edit_profile_status', '_bx_channels_menu_item_title_edit_profile_status', 'page.php?i=edit-channel-profile-status&id={content_id}', '', '', 'archive', '', 2147483647, 1, 0, 55 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'bx_channels_view_actions_more' AND `name` = 'edit-channel-profile-status');
