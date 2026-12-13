-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Compact menu: its description. Only where it has none.
UPDATE `sys_objects_menu` SET `info` = '_bx_artificer_menu_info_sidebar_site' WHERE `object` = 'bx_artificer_sidebar_site' AND `info` = '';
