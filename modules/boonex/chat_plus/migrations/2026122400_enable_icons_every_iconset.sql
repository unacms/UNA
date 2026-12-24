-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'comment-alt' WHERE `set_name` = 'sys_site' AND `module` = 'bx_chat_plus' AND `name` = 'chat-plus' AND `icon` = 'comment-alt col-blue3';
UPDATE `sys_menu_items` SET `icon` = 'comment-alt' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_chat_plus' AND `name` = 'chat-plus' AND `icon` = 'comment-alt col-blue3';
