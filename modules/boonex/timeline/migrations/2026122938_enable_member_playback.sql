-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

SET @iPlaybackOrder = (SELECT COALESCE(MAX(`order`), 0) + 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_account_settings_info' AND `cell_id` = 1);
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_account_settings_info', 1, 'bx_timeline', '', '_bx_timeline_playback_title', 11, 2147483647, 'service', 'a:2:{s:6:"module";s:11:"bx_timeline";s:6:"method";s:17:"playback_settings";}', 1, 0, 1, @iPlaybackOrder
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `module`='bx_timeline' AND `object`='sys_account_settings_info' AND `title`='_bx_timeline_playback_title');

INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
SELECT 'account', 'delete', `h`.`id` FROM `sys_alerts_handlers` AS `h`
WHERE `h`.`name` = 'bx_timeline' AND NOT EXISTS (
    SELECT 1 FROM `sys_alerts` WHERE `unit` = 'account' AND `action` = 'delete' AND `handler_id` = `h`.`id`
);
