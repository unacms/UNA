-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
SET @iCategoryId = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'account' LIMIT 1);
INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_profile_completion_mode', '_adm_stg_cpt_option_sys_profile_completion_mode', 'selected', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:28:"get_profile_completion_modes";s:5:"class";s:20:"TemplServiceProfiles";}', '', '', 80 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_profile_completion_mode');
INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_profile_completion_fields', '_adm_stg_cpt_option_sys_profile_completion_fields', 'bx_persons:picture,description', 'digit', '', '', '', 81 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_profile_completion_fields');
INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_profile_completion_limit', '_adm_stg_cpt_option_sys_profile_completion_limit', '2', 'digit', '', '', '', 82 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_profile_completion_limit');
INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_profile_completion_random', '_adm_stg_cpt_option_sys_profile_completion_random', '', 'checkbox', '', '', '', 83 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_profile_completion_random');
INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_profile_completion_delay', '_adm_stg_cpt_option_sys_profile_completion_delay', '604800', 'digit', '', '', '', 84 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_profile_completion_delay');
INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_profile_completion_progress', '_adm_stg_cpt_option_sys_profile_completion_progress', 'on', 'checkbox', '', '', '', 85 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_profile_completion_progress');

SET @iBlockOrder = IFNULL((SELECT MAX(`order`) FROM `sys_pages_blocks` WHERE `object` = '' AND `cell_id` = 0), 0);
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT '', 0, 'system', '', '_sys_page_block_title_profile_completion', 11, 0, 0, 2147483644, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:18:"profile_completion";s:6:"params";a:0:{}s:5:"class";s:20:"TemplServiceProfiles";}', 0, 1, 1, @iBlockOrder + 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = '' AND `title` = '_sys_page_block_title_profile_completion');

-- Keep customized home pages intact. Operators can add the block from the library.
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_home', 4, 'system', '', '_sys_page_block_title_profile_completion', 11, 0, 0, 2147483644, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:18:"profile_completion";s:6:"params";a:0:{}s:5:"class";s:20:"TemplServiceProfiles";}', 1, 1, 1, 1 FROM DUAL
WHERE EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_home' AND `cell_id` = 4 AND `title` = '_sys_page_block_title_recom_friends' AND `active` = 1)
AND NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_home' AND (`title` = '_sys_page_block_title_profile_completion' OR (`cell_id` = 4 AND `order` >= 1)));
