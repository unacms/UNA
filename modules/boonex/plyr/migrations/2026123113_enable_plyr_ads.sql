-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `info`, `type`, `check`, `check_params`, `check_error`, `extra`, `order`)
SELECT 'bx_plyr_option_ad_tag', '', `id`, '_bx_plyr_option_ad_tag', '_bx_plyr_option_ad_tag_info', 'text', 'AdTag', '', '_bx_plyr_option_ad_tag_error', '', 30
FROM `sys_options_categories`
WHERE `name` = 'bx_plyr_general'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_plyr_option_ad_tag');
