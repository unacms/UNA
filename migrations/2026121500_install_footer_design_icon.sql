-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install

-- Update only the stock Design trigger. Preserve custom icons, links, labels and visibility.
UPDATE `sys_menu_items` SET `icon`='palette', `icon_only`=1
WHERE `set_name`='sys_footer' AND `module`='system' AND `name`='switch_template'
  AND `title_system`='_sys_menu_item_title_system_switch_template'
  AND `title`='_sys_menu_item_title_switch_template'
  AND `icon`='' AND `icon_only`=0
  AND `link`='javascript:void(0);'
  AND `onclick`='bx_menu_popup(''sys_switch_template'', this, {pointer: {flip: true}});';
