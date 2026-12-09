-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Site settings: "Edit text in place on pages" (sys_page_inplace_edit), off. The operator switches on edit mode on a
-- page and changes its text, HTML and raw HTML blocks there, on the site and in the apps.
INSERT IGNORE INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `id`, 'sys_page_inplace_edit', '_adm_stg_cpt_option_sys_page_inplace_edit', '_adm_stg_inf_option_sys_page_inplace_edit', '', 'checkbox', '', '', '', 8
FROM `sys_options_categories` WHERE `name` = 'site_settings';
