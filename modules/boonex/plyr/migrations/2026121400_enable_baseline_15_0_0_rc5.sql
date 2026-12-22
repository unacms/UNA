-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_options` SET `category_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'sys_editor' ORDER BY `id` LIMIT 1) AS `ref`) WHERE `name` = 'sys_player_default' AND `category_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'hidden' ORDER BY `id` LIMIT 1) AS `ref`);
UPDATE `sys_options` SET `order` = '110' WHERE `name` = 'sys_player_default' AND `order` = '55';
