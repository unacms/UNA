-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_acl_stripe_promotion_codes', '', c.`id`, '_bx_acl_option_stripe_promotion_codes', 'checkbox', '', '', '', 3
FROM `sys_options_categories` c
JOIN `sys_options_types` t ON t.`id` = c.`type_id`
WHERE t.`name` = 'bx_acl' AND c.`name` = 'bx_acl'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_acl_stripe_promotion_codes');
