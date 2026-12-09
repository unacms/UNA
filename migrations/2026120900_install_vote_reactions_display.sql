-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Reaction style (Studio > Settings > Global > Reactions): draw reactions as icons, as emoji, or by each reaction's own setting in the Reactions data list.
SET @iCategoryId = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'reactions' LIMIT 1);
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_vote_reactions_display', '_adm_stg_cpt_option_sys_vote_reactions_display', '_adm_stg_inf_option_sys_vote_reactions_display', 'icon', 'select', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:34:"get_options_vote_reactions_display";s:5:"class";s:13:"TemplServices";}', '', '', 5 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_vote_reactions_display');
