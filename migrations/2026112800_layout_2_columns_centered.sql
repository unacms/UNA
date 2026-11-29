-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Centered split layout (wide flexible left + thin 28rem right), used by Sign up so it matches the guest splash on the site and in NEO.

INSERT IGNORE INTO `sys_pages_layouts` (`id`, `name`, `icon`, `title`, `template`, `cells_number`) VALUES
(22, '2_columns_centered', 'layout_2_columns_centered.png', '_sys_layout_2_columns_centered', 'layout_2_columns_centered.html', 2);

INSERT IGNORE INTO `sys_pages_layout_columns` (`layout_id`, `index`, `name`, `width`) VALUES
(22, 1, 'left', '2/3'),
(22, 2, 'right', '1/3');

-- Move Sign up from 2_columns (4, set by 2026112495) to 2_columns_centered (22), leaving pages with another layout alone.
UPDATE `sys_objects_page` SET `layout_id` = 22 WHERE `object` = 'sys_create_account' AND `module` = 'system' AND `layout_id` = 4;
