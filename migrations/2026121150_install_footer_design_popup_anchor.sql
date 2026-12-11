-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- The footer's Design switcher opens its menu at itself, above it where there is no room below, as the language
-- switcher does, instead of in the middle of the window behind a fog. A site that changed the item's onclick keeps it.
UPDATE `sys_menu_items` SET `onclick` = 'bx_menu_popup(''sys_switch_template'', this, {pointer: {flip: true}});'
WHERE `set_name` = 'sys_footer' AND `module` = 'system' AND `name` = 'switch_template' AND `onclick` = 'bx_menu_popup(''sys_switch_template'', window);';
