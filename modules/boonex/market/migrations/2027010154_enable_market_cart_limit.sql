-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_market_single_quantity_max', '100', `id`, '_bx_market_option_single_quantity_max', 'digit', '', '', '', 5
FROM `sys_options_categories` WHERE `name` = 'bx_market'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_market_single_quantity_max');
