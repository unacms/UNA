-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'bx_accounts_menu_manage_tools', 'bx_accounts', 'two-factor', '_sys_account_two_factor_title', '_sys_account_two_factor_title', 'page.php?i=account-settings-two-factor&manage_id={content_id}', '', '_self', 'shield-check', '', 192, 1, 0, 12
FROM DUAL WHERE NOT EXISTS (
    SELECT 1 FROM `sys_menu_items` WHERE `set_name`='bx_accounts_menu_manage_tools' AND `name`='two-factor'
);
