-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
UPDATE `sys_options` SET `extra` = 'Local,S3,S3v4,S3v4alt,Cloudinary' WHERE `name` = 'sys_storage_default' AND `extra` = 'Local,S3,S3v4,S3v4alt';

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_storage_cloudinary_cloud', '_adm_stg_cpt_option_sys_storage_cloudinary_cloud', '', 'digit', '', '', '', 15
FROM `sys_options` WHERE `name` = 'sys_storage_default'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_storage_cloudinary_cloud');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_storage_cloudinary_key', '_adm_stg_cpt_option_sys_storage_cloudinary_key', '', 'digit', '', '', '', 16
FROM `sys_options` WHERE `name` = 'sys_storage_default'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_storage_cloudinary_key');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_storage_cloudinary_secret', '_adm_stg_cpt_option_sys_storage_cloudinary_secret', '', 'secret', '', '', '', 17
FROM `sys_options` WHERE `name` = 'sys_storage_default'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_storage_cloudinary_secret');

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `category_id`, 'sys_storage_cloudinary_region', '_adm_stg_cpt_option_sys_storage_cloudinary_region', 'US', 'select', 'US,EU,AP', '', '', 18
FROM `sys_options` WHERE `name` = 'sys_storage_default'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_storage_cloudinary_region');
