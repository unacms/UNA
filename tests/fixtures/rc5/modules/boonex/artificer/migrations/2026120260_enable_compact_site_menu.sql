-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Compact site menu: Site menu on small screens, drawn as Compact menu draws Main menu.
SET @iTemplId = (SELECT `id` FROM `sys_menu_templates` WHERE `template` = 'menu_sidebar_site.html' AND `title` = '_bx_artificer_menu_template_title_sidebar_site' LIMIT 1);
INSERT IGNORE INTO `sys_objects_menu` (`object`, `title`, `set_name`, `module`, `template_id`, `cache`, `deletable`, `active`, `override_class_name`, `override_class_file`)
SELECT 'bx_artificer_sidebar_site_visitor', '_bx_artificer_menu_title_sidebar_site_visitor', 'sys_site_visitor', 'bx_artificer', @iTemplId, 'per_acl', 0, 1, 'BxTemplMenuSidebarSite', '' FROM DUAL WHERE @iTemplId IS NOT NULL;
UPDATE `sys_objects_menu` SET `info` = '_bx_artificer_menu_info_sidebar_site_visitor' WHERE `object` = 'bx_artificer_sidebar_site_visitor' AND `info` = '';
