-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

SET @iCategId = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_twitter_general');
INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `order`, `extra`)
SELECT 'bx_twitter_follow_client', '', @iCategId, '_bx_twitter_follow_client', 'digit', '', '', 30, ''
WHERE @iCategId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_twitter_follow_client');
INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `order`, `extra`)
SELECT 'bx_twitter_follow_secret', '', @iCategId, '_bx_twitter_follow_secret', 'secret', '', '', 31, ''
WHERE @iCategId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_twitter_follow_secret');

SET @iParent = IFNULL((SELECT `id` FROM `sys_menu_items` WHERE `set_name`='sys_account_settings' AND `name`='account-settings-section-profile' LIMIT 1), 0);
SET @iOrder = (SELECT IFNULL(MAX(`order`), 0) + 1 FROM `sys_menu_items` WHERE `set_name`='sys_account_settings' AND `order` < 9999);
INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `icon`, `visible_for_levels`, `active`, `copyable`, `editable`, `order`, `parent_id`)
SELECT 'sys_account_settings', 'bx_twitter', 'twitter-follows', '_bx_twitter_follows', '_bx_twitter_follows', 'modules/?r=twitter/follows', 'fab twitter', 2147483646, 0, 0, 1, @iOrder, @iParent
WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name`='sys_account_settings' AND `name`='twitter-follows');
