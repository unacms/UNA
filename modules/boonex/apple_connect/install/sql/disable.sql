SET @sProvider := 'bx_apple_connect';
DELETE FROM `sys_objects_auths` WHERE `Name` = @sProvider;
DELETE FROM `sys_menu_items` WHERE `module` = @sProvider;
DELETE a, h FROM `sys_alerts_handlers` h LEFT JOIN `sys_alerts` a ON a.`handler_id` = h.`id` WHERE h.`name` = @sProvider;
DELETE t, c, o FROM `sys_options_types` t LEFT JOIN `sys_options_categories` c ON c.`type_id` = t.`id` LEFT JOIN `sys_options` o ON o.`category_id` = c.`id` WHERE t.`name` = @sProvider;
