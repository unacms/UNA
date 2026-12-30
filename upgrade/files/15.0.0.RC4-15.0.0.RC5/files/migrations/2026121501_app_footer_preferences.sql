-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- Previously NEO supplied these controls locally. Leave disabled and customised rows alone.
UPDATE `sys_menu_items` SET `active_api`=1
WHERE `set_name`='sys_footer' AND `module`='system' AND `active_api`=0 AND `active`=1
  AND `link`='javascript:void(0);' AND COALESCE(`config_api`, '')=''
  AND ((`name`='color_scheme' AND `onclick`='bx_menu_popup_inline(''#bx-menu-footer-color-scheme'', this, {pointer: {flip: true}});')
    OR (`name`='sounds' AND `onclick`='bx_menu_popup_inline(''#bx-menu-footer-sounds'', this, {pointer: {flip: true}});'));
