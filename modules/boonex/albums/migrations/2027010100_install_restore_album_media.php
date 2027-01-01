<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 *
 * Older uploads can lack either the media author or the storage ghost used
 * to sort the album. Keep this data repair in PHP so the release fold carries
 * it even though an empty install has no media to compare.
 *
 * A file has one ghost per storage object. Leave conflicting album links
 * alone rather than choosing an owner or moving an existing ghost.
 */
BxDolMigrationsHelper::sql(<<<'SQL'
UPDATE `bx_albums_files2albums` AS `r`
INNER JOIN `bx_albums_albums` AS `a` ON `a`.`id` = `r`.`content_id`
INNER JOIN `bx_albums_files` AS `f` ON `f`.`id` = `r`.`file_id`
LEFT JOIN `bx_albums_files2albums` AS `other` ON `other`.`file_id` = `r`.`file_id` AND `other`.`content_id` <> `r`.`content_id`
LEFT JOIN `sys_storage_ghosts` AS `g` ON `g`.`id` = `r`.`file_id` AND `g`.`object` = 'bx_albums_files'
SET `r`.`author` = `a`.`author`
WHERE `r`.`author` = 0 AND `a`.`author` > 0 AND `other`.`id` IS NULL
  AND (`g`.`iid` IS NULL OR `g`.`content_id` = `r`.`content_id`);

INSERT IGNORE INTO `sys_storage_ghosts` (`id`, `object`, `content_id`, `profile_id`, `created`, `order`)
SELECT `r`.`file_id`, 'bx_albums_files', `r`.`content_id`, `r`.`author`, `f`.`added`, `r`.`order`
FROM `bx_albums_files2albums` AS `r`
INNER JOIN `bx_albums_albums` AS `a` ON `a`.`id` = `r`.`content_id`
INNER JOIN `bx_albums_files` AS `f` ON `f`.`id` = `r`.`file_id`
LEFT JOIN `sys_storage_ghosts` AS `g` ON `g`.`id` = `r`.`file_id` AND `g`.`object` = 'bx_albums_files'
LEFT JOIN `bx_albums_files2albums` AS `other` ON `other`.`file_id` = `r`.`file_id` AND `other`.`content_id` <> `r`.`content_id`
WHERE `g`.`iid` IS NULL AND `other`.`id` IS NULL AND `r`.`author` > 0;
SQL
);
