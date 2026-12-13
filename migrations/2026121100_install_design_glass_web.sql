-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Designer > Settings > Glass buttons (web): JSON optics config for NEO web.
SET @iCategoryId = (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'templates');
INSERT INTO `sys_options`(`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT @iCategoryId, 'sys_design_glass_web', '_adm_stg_cpt_option_sys_design_glass_web', '', 'text', '', '', '', 33 FROM DUAL
WHERE @iCategoryId IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_design_glass_web');
