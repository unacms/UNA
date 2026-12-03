-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Footer: Contact goes with the links, just before the copyright notice; it was added after the last item, among the
-- tools (language, theme, accessibility). Only a Contact that is still after the copyright notice moves.
SET @iCopyright = (SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'copyright' LIMIT 1);
SET @iContact = (SELECT `order` FROM `sys_menu_items` WHERE `set_name` = 'sys_footer' AND `module` = 'bx_contact' AND `name` = 'contact' LIMIT 1);
UPDATE `sys_menu_items` SET `order` = `order` + 1
WHERE `set_name` = 'sys_footer' AND `order` >= @iCopyright AND `order` < 9999 AND NOT (`module` = 'bx_contact' AND `name` = 'contact') AND @iContact > @iCopyright;
UPDATE `sys_menu_items` SET `order` = @iCopyright
WHERE `set_name` = 'sys_footer' AND `module` = 'bx_contact' AND `name` = 'contact' AND `order` > @iCopyright;
