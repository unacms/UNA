-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

UPDATE `sys_options`
SET `caption` = '_sys_account_two_factor_title', `value` = IF(`value` = '', 'off', `value`), `type` = 'select', `extra` = 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:20:"get_two_factor_modes";s:5:"class";s:18:"BaseServiceAccount";}'
WHERE `name` = 'sys_account_activation_2fa_enable' AND `type` = 'checkbox';

INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`)
SELECT 'sys_account_settings_two_factor', 'system', 'sys_account', '_sys_account_two_factor_title', 0
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_form_displays` WHERE `display_name`='sys_account_settings_two_factor'
);

INSERT INTO `sys_form_inputs` (`object`, `module`, `name`, `value`, `values`, `checked`, `type`, `caption_system`, `caption`, `info`, `required`, `collapsed`, `html`, `attrs`, `attrs_tr`, `attrs_wrapper`, `checker_func`, `checker_params`, `checker_error`, `db_pass`, `db_params`, `editable`, `deletable`)
SELECT 'sys_account', 'system', 'use_two_factor', '1', '', 0, 'switcher', '_sys_account_two_factor_use', '_sys_account_two_factor_use', '', 0, 0, 0, '', '', '', '', '', '', '', '', 0, 0
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_form_inputs` WHERE `object`='sys_account' AND `name`='use_two_factor'
);

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'sys_account_settings_two_factor', 'use_two_factor', 2147483647, 1, 1
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name`='sys_account_settings_two_factor' AND `input_name`='use_two_factor'
);

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'sys_account_settings_two_factor', 'password_current', 2147483647, 1, 2
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name`='sys_account_settings_two_factor' AND `input_name`='password_current'
);

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'sys_account_settings_two_factor', 'do_submit', 2147483647, 1, 3
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name`='sys_account_settings_two_factor' AND `input_name`='do_submit'
);

INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `order`, `parent_id`)
SELECT 'sys_account_settings', 'system', 'account-settings-two-factor', '_sys_account_two_factor_title', '_sys_account_two_factor_title', 'page.php?i=account-settings-two-factor', '', '', 'shield-check', '', 2147483646, 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:23:"is_two_factor_available";s:5:"class";s:19:"TemplServiceAccount";}', 1, 1, 7, COALESCE((SELECT `id` FROM `sys_menu_items` WHERE `set_name`='sys_account_settings' AND `name`='account-settings-section-account' LIMIT 1), 0)
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_menu_items` WHERE `set_name`='sys_account_settings' AND `name`='account-settings-two-factor'
);

INSERT INTO `sys_objects_page` (`object`, `uri`, `title_system`, `title`, `module`, `cover`, `layout_id`, `submenu`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`, `sticky_columns`)
SELECT 'sys_account_settings_two_factor', 'account-settings-two-factor', '_sys_account_two_factor_title', '_sys_account_two_factor_title', 'system', 1, 5, '', 2147483646, 1, 'member.php', '', '', '', 0, 1, 0, 'BxTemplPageAccount', '', 0
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_objects_page` WHERE `object`='sys_account_settings_two_factor' OR `uri`='account-settings-two-factor'
);

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_account_settings_two_factor', 1, 'system', '', '_sys_account_two_factor_title', 11, 0, 0, 2147483646, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:27:"account_settings_two_factor";s:6:"params";a:0:{}s:5:"class";s:19:"TemplServiceAccount";}', 0, 1, 1, 1
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_pages_blocks` WHERE `object`='sys_account_settings_two_factor' AND `module`='system'
);
