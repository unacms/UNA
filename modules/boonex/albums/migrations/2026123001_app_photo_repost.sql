-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: app

UPDATE `sys_menu_items` SET `active_api`=1 WHERE `set_name`='bx_albums_view_actions_media' AND `module`='bx_albums' AND `name`='repost';
