-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

INSERT INTO `sys_menu_items` (`set_name`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `active`, `copyable`, `order`)
SELECT 'sys_cmts_item_manage', 'bx_forum', 'item-copy-link', '_bx_forum_txt_copy_link', '_bx_forum_txt_copy_link', '{comment_url}', 'bx_copy_to_clipboard(this.href, () => $(this).closest(''.bx-popup-applied'').dolPopupHide(), () => window.prompt(this.textContent.trim(), this.href)); return false;', '_self', 'link', '', 2147483647, 1, 0, 0
WHERE NOT EXISTS (
    SELECT 1 FROM `sys_menu_items` WHERE `set_name` = 'sys_cmts_item_manage' AND `name` = 'item-copy-link'
);
