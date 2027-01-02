-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

INSERT INTO `sys_form_displays` (`display_name`, `module`, `object`, `title`, `view_mode`)
SELECT 'sys_account_settings_phone', 'system', 'sys_account', '_sys_form_display_account_settings_phone', 0
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_form_displays` WHERE `display_name`='sys_account_settings_phone'
);

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'sys_account_settings_phone', 'phone', 2147483647, 1, 1
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name`='sys_account_settings_phone' AND `input_name`='phone'
);

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'sys_account_settings_phone', 'password_current', 2147483647, 1, 2
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name`='sys_account_settings_phone' AND `input_name`='password_current'
);

INSERT INTO `sys_form_display_inputs` (`display_name`, `input_name`, `visible_for_levels`, `active`, `order`)
SELECT 'sys_account_settings_phone', 'do_submit', 2147483647, 1, 3
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_form_display_inputs` WHERE `display_name`='sys_account_settings_phone' AND `input_name`='do_submit'
);

INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `order`, `parent_id`)
SELECT 'sys_account_settings', 'system', 'account-settings-phone', '_sys_menu_item_title_system_account_settings_phone', '_sys_menu_item_title_account_settings_phone', 'page.php?i=account-settings-phone', '', '', 'phone', '', 2147483646, 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:27:"is_phone_settings_available";s:5:"class";s:19:"TemplServiceAccount";}', 1, 1, 5, COALESCE((SELECT `id` FROM `sys_menu_items` WHERE `set_name`='sys_account_settings' AND `name`='account-settings-section-account' LIMIT 1), 0)
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_menu_items` WHERE `set_name`='sys_account_settings' AND `name`='account-settings-phone'
);

INSERT INTO `sys_objects_page` (`object`, `uri`, `title_system`, `title`, `module`, `cover`, `layout_id`, `submenu`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`, `sticky_columns`)
SELECT 'sys_account_settings_phone', 'account-settings-phone', '_sys_page_title_system_account_settings_phone', '_sys_page_title_account_settings_phone', 'system', 1, 5, '', 2147483646, 1, 'member.php', '', '', '', 0, 1, 0, 'BxTemplPageAccount', '', 0
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_objects_page` WHERE `object`='sys_account_settings_phone' OR `uri`='account-settings-phone'
);

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_account_settings_phone', 1, 'system', '', '_sys_page_block_title_account_settings_phone', 11, 0, 0, 2147483646, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:22:"account_settings_phone";s:6:"params";a:0:{}s:5:"class";s:19:"TemplServiceAccount";}', 0, 1, 1, 1
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_pages_blocks` WHERE `object`='sys_account_settings_phone' AND `module`='system'
);
