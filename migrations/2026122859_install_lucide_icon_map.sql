-- UNA-Migration-Scope: install
-- UNA-Migration-Min-System-Version: 15.0.0-RC5
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`) SELECT `id`, 'sys_lucide_icon_map', '_adm_stg_cpt_option_lucide_icon_map', '_adm_stg_inf_option_lucide_icon_map', '', 'text', '', '', '', 106 FROM `sys_options_categories` WHERE `name` = 'sys_interface' AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_lucide_icon_map');
