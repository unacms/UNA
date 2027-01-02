-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `bx_custom_oauth_links` (
    `account_id` int unsigned NOT NULL,
    `provider` varchar(32) NOT NULL,
    `identity_hash` char(64) NOT NULL,
    `password_changed` int unsigned NOT NULL,
    PRIMARY KEY (`account_id`, `provider`),
    UNIQUE KEY `identity_hash` (`identity_hash`)
);

SET @sOAuthIcon := 'bx_custom_oauth@modules/boonex/custom_oauth/|std-icon.svg';
INSERT INTO `sys_std_pages` (`index`, `name`, `header`, `caption`, `icon`) SELECT 3, 'bx_custom_oauth', '_bx_custom_oauth', '_bx_custom_oauth', @sOAuthIcon WHERE NOT EXISTS (SELECT 1 FROM `sys_std_pages` WHERE `name` = 'bx_custom_oauth');
SET @iPage := (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'bx_custom_oauth');
INSERT INTO `sys_std_widgets` (`page_id`, `module`, `type`, `url`, `click`, `icon`, `caption`, `cnt_notices`, `cnt_actions`) SELECT @iPage, 'bx_custom_oauth', 'integrations', '{url_studio}module.php?name=bx_custom_oauth', '', @sOAuthIcon, '_bx_custom_oauth', '', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:11:"get_actions";s:6:"params";a:0:{}s:5:"class";s:18:"TemplStudioModules";}' WHERE NOT EXISTS (SELECT 1 FROM `sys_std_widgets` WHERE `module` = 'bx_custom_oauth');
SET @iWidget := (SELECT `id` FROM `sys_std_widgets` WHERE `module` = 'bx_custom_oauth' AND `page_id` = @iPage LIMIT 1);
SET @iHome := (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'home');
SET @iOrder := (SELECT IFNULL(MAX(`order`), 0) FROM `sys_std_pages_widgets` WHERE `page_id` = @iHome);
INSERT INTO `sys_std_pages_widgets` (`page_id`, `widget_id`, `order`) SELECT @iHome, @iWidget, @iOrder + 1 WHERE NOT EXISTS (SELECT 1 FROM `sys_std_pages_widgets` WHERE `widget_id` = @iWidget);
