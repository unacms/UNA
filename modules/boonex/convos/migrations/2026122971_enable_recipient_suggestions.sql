-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_convos_suggest_friends_only', '', `id`, '_bx_cnv_option_suggest_friends_only', 'checkbox', '', '', '', 2
FROM `sys_options_categories`
WHERE `name` = 'bx_convos'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_convos_suggest_friends_only');
