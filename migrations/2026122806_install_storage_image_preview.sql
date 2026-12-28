-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install

-- Make room before File name once. Preserve custom widths and relative field order.
UPDATE `sys_grid_fields` AS f
JOIN `sys_grid_fields` AS n ON n.`object` = f.`object` AND n.`name` = 'file_name'
LEFT JOIN `sys_grid_fields` AS p ON p.`object` = f.`object` AND p.`name` = 'preview'
SET f.`order` = f.`order` + 1,
    f.`width` = IF(f.`name` = 'file_name' AND f.`width` = '24%', '18%', f.`width`)
WHERE f.`object` = 'sys_studio_strg_images' AND f.`order` >= n.`order` AND p.`id` IS NULL;

INSERT INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `translatable`, `chars_limit`, `params`, `order`)
SELECT n.`object`, 'preview', '_Preview', '6%', 0, 0, '', n.`order` - 1
FROM `sys_grid_fields` AS n
WHERE n.`object` = 'sys_studio_strg_images' AND n.`name` = 'file_name'
AND NOT EXISTS (SELECT 1 FROM `sys_grid_fields` WHERE `object` = 'sys_studio_strg_images' AND `name` = 'preview');
