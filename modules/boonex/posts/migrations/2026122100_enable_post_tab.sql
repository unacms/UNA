-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

UPDATE `sys_menu_items` SET `icon` = 'file-pen'
WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_posts' AND `name` = 'create-post' AND `icon` = 'file-text';
