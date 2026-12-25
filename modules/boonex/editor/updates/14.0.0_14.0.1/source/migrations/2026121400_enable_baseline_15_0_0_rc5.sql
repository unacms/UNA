-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026112332_settings_type_en 2026112377_settings_title_en
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor' ORDER BY `id` LIMIT 1) AS `ref`) WHERE `name` = 'sys_editor_default' AND `category_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden' ORDER BY `id` LIMIT 1) AS `ref`);
UPDATE `sys_options` SET `order` = '101' WHERE `name` = 'sys_editor_default' AND `order` = '50';
