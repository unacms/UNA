-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Google Connect: the iOS and Android apps' Client IDs, which UNA sends to the apps (NEO) with each page so they
-- sign in with the site's own Google settings. sys_options has a unique key on the name, so INSERT IGNORE is safe
-- to run again and leaves an admin's own value alone.
INSERT IGNORE INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `order`, `extra`)
SELECT 'bx_googlecon_ios_client_id', '', `id`, '_bx_googlecon_option_ios_client_id', 'digit', '', '', 24, ''
FROM `sys_options_categories` WHERE `name` = 'bx_googlecon_general';

INSERT IGNORE INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `order`, `extra`)
SELECT 'bx_googlecon_android_client_id', '', `id`, '_bx_googlecon_option_android_client_id', 'digit', '', '', 26, ''
FROM `sys_options_categories` WHERE `name` = 'bx_googlecon_general';
