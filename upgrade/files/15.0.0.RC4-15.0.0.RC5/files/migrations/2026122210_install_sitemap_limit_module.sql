-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Sitemap: how many entries of one app it lists, a hidden option (Developer > Settings), 1000 as before.

INSERT IGNORE INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT `id`, 'sys_sitemap_limit_module', '_adm_stg_cpt_option_sys_sitemap_limit_module', '', '1000', 'digit', '', '', '', '', 320 FROM `sys_options_categories` WHERE `name` = 'hidden';
