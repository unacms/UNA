-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_transcoder_cloudinary', '_adm_stg_cpt_option_sys_transcoder_cloudinary', '', 'checkbox', '', '', '', 19
FROM `sys_options` WHERE `name` = 'sys_storage_default'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_transcoder_cloudinary');
