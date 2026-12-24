-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- The 15.0.0-RC5 baseline renamed these icons only where the icon set was Lucide.
-- Every site gets the names a new install has, whatever its icon set.

UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'sys_toolbar_member' AND `module` = 'bx_messenger' AND `name` = 'notifications-messenger' AND `icon` = 'comments col-green1';
UPDATE `sys_menu_items` SET `icon` = 'inbox' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'inbox' AND `icon` = 'inbox col-red3';
UPDATE `sys_menu_items` SET `icon` = 'message-circle' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'direct' AND `icon` = 'comment col-blue1';
UPDATE `sys_menu_items` SET `icon` = 'messages-square' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'threads' AND `icon` = 'comments col-blue2';
UPDATE `sys_menu_items` SET `icon` = 'bookmark' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'saved' AND `icon` = 'bookmark col-red1';
UPDATE `sys_menu_items` SET `icon` = 'star' WHERE `set_name` = 'bx_messenger_nav_menu' AND `module` = 'bx_messenger' AND `name` = 'favorites' AND `icon` = 'star col-red2';
