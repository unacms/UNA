-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `sys_account_authenticators` (
    `account_id` int unsigned NOT NULL,
    `secret` varbinary(255) NOT NULL,
    `last_step` int unsigned NOT NULL,
    `recovery` text NOT NULL,
    PRIMARY KEY (`account_id`)
);

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `id`, 'sys_account_authenticator_enable', '_sys_authenticator_option', '', 'checkbox', '', '', '', 109
FROM `sys_options_categories` WHERE `name` = 'sys_sign_in_protection'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_account_authenticator_enable');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_account_settings_pwd', 1, 'system', '', '_sys_authenticator_title', 11, 0, 0, 2147483647, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:30:"account_settings_authenticator";s:6:"params";a:0:{}s:5:"class";s:19:"TemplServiceAccount";}', 0, 0, 1, 2
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_account_settings_pwd' AND `title` = '_sys_authenticator_title');
