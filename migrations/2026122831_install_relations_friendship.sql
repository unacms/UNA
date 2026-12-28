-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`) SELECT `id`, 'sys_relations_require_friendship', '_adm_stg_cpt_option_sys_relations_require_friendship', 'on', 'checkbox', '', '', '', '', 103 FROM `sys_options_categories` WHERE `name`='sys_relations' AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name`='sys_relations_require_friendship');
