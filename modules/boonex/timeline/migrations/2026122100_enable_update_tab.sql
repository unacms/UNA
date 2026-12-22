-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- The old defaults were appended in installation order. Leave Studio reorders
-- and extended menus alone. The Plus menu has a separate set of items.
SET @bx_timeline_default_tabs = (
    SELECT COUNT(*) IN (2, 3)
        AND GROUP_CONCAT(`order` ORDER BY `id`) IN ('1,2', '1,2,3')
        AND COUNT(DISTINCT `name`) = COUNT(*)
        AND SUM(`name` IN ('create-item', 'create-post', 'create-discussion')) = COUNT(*)
    FROM `sys_menu_items` WHERE `set_name` = 'sys_create_post'
);
UPDATE `sys_menu_items` SET `order` = 0
WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_timeline' AND `name` = 'create-item'
    AND @bx_timeline_default_tabs AND `order` > 1 AND `icon` = 'clock';
UPDATE `sys_menu_items` SET `icon` = 'square-pen'
WHERE `set_name` = 'sys_create_post' AND `module` = 'bx_timeline' AND `name` = 'create-item' AND `icon` = 'clock';
