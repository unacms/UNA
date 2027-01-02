-- UNA-Migration-Scope: install
-- UNA-Migration-Min-System-Version: 15.0.0-RC5
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`) SELECT `id`, 'bx_artificer_lucide_icon_map', '_adm_stg_cpt_option_lucide_icon_map', '_adm_stg_inf_option_lucide_icon_map', '', 'text', '', '', '', 20 FROM `sys_options_categories` WHERE `name` = 'bx_artificer_system' AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_artificer_lucide_icon_map');
