-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: app
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `object`='sys_favorites' AND `module`='system' AND `title_system`='_sys_page_title_favorites';
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='sys_profile_stats' AND `name`='favorites' AND `module`='system' AND `title_system`='_sys_page_title_favorites' AND `link`='page.php?i=favorites';
