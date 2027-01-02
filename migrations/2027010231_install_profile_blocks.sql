-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `sys_profile_blocks` (
  `profile` int unsigned NOT NULL,
  `blocked` int unsigned NOT NULL,
  PRIMARY KEY (`profile`, `blocked`),
  KEY `blocked` (`blocked`, `profile`)
);

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_account_settings_info', 1, 'system', '', '_sys_blocked_profiles', 11, 0, 0, 2147483646, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:14:"profile_blocks";s:6:"params";a:0:{}s:5:"class";s:19:"TemplServiceAccount";}', 0, 1, 1, 2
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object`='sys_account_settings_info' AND `content`='a:4:{s:6:"module";s:6:"system";s:6:"method";s:14:"profile_blocks";s:6:"params";a:0:{}s:5:"class";s:19:"TemplServiceAccount";}');
