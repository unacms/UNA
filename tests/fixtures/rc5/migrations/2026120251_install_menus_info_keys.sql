-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Menus: the system menus' descriptions. Only where a menu has none, so a description set in Studio stays.
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_main' WHERE `object` = 'sys_site' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_main_in_panel' WHERE `object` = 'sys_site_in_panel' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_application' WHERE `object` = 'sys_application' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_homepage' WHERE `object` = 'sys_homepage' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_submenu' WHERE `object` = 'sys_site_submenu' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_manage' WHERE `object` = 'sys_site_manage' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_panel' WHERE `object` = 'sys_site_panel' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_footer' WHERE `object` = 'sys_footer' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_tabbar' WHERE `object` = 'sys_tabbar' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_toolbar_site' WHERE `object` = 'sys_toolbar_site' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_toolbar_member' WHERE `object` = 'sys_toolbar_member' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_toolbar_application' WHERE `object` = 'sys_toolbar_application' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_add_content' WHERE `object` = 'sys_add_content' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_account_popup' WHERE `object` = 'sys_account_popup' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_account_notifications' WHERE `object` = 'sys_account_notifications' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_profile_stats' WHERE `object` = 'sys_profile_stats' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_profile_stats_tiles' WHERE `object` = 'sys_profile_stats_tiles' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_profile_followings' WHERE `object` = 'sys_profile_followings' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_profile_memberships' WHERE `object` = 'sys_profile_memberships' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_apps_sidebar' WHERE `object` = 'sys_apps_sidebar' AND `info` = '';
UPDATE `sys_objects_menu` SET `info` = '_sys_menu_info_apps_menu' WHERE `object` = 'sys_apps_menu' AND `info` = '';
