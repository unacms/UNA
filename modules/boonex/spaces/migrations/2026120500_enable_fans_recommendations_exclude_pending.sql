-- UNA-Migration-Scope: enable
-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Spaces recommendations: exclude spaces that already have a pending incoming invitation for the profile.

UPDATE `sys_recommendation_criteria` AS `c`
INNER JOIN `sys_objects_recommendation` AS `o` ON `o`.`id` = `c`.`object_id` AND `o`.`name` = 'bx_spaces_fans'
SET `c`.`source` = 'SELECT `tgf`.`content` AS `id`, SUM({points}) AS `value` FROM `sys_profiles_conn_friends` AS `tf` INNER JOIN `bx_spaces_fans` AS `tgf` ON `tf`.`content`=`tgf`.`initiator` AND `tgf`.`content` NOT IN (SELECT `content` FROM `bx_spaces_fans` WHERE `initiator`={profile_id}) AND `tgf`.`content` NOT IN (SELECT `initiator` FROM `bx_spaces_fans` WHERE `content`={profile_id}) AND `tgf`.`mutual`=''1'' WHERE `tf`.`initiator`={profile_id} AND `tf`.`mutual`=''1'' GROUP BY `id`'
WHERE `c`.`name` = 'by_friends'
  AND `c`.`source` = 'SELECT `tgf`.`content` AS `id`, SUM({points}) AS `value` FROM `sys_profiles_conn_friends` AS `tf` INNER JOIN `bx_spaces_fans` AS `tgf` ON `tf`.`content`=`tgf`.`initiator` AND `tgf`.`content` NOT IN (SELECT `content` FROM `bx_spaces_fans` WHERE `initiator`={profile_id}) AND `tgf`.`mutual`=''1'' WHERE `tf`.`initiator`={profile_id} AND `tf`.`mutual`=''1'' GROUP BY `id`';

UPDATE `sys_recommendation_criteria` AS `c`
INNER JOIN `sys_objects_recommendation` AS `o` ON `o`.`id` = `c`.`object_id` AND `o`.`name` = 'bx_spaces_fans'
SET `c`.`source` = 'SELECT `tgf`.`content` AS `id`, SUM({points}) AS `value` FROM `sys_profiles_conn_subscriptions` AS `ts` INNER JOIN `sys_profiles` AS `tp` ON `ts`.`content`=`tp`.`id` AND `tp`.`type` IN ({profile_types}) AND `tp`.`status`=''active'' INNER JOIN `bx_spaces_fans` AS `tgf` ON `ts`.`content`=`tgf`.`initiator` AND `tgf`.`content` NOT IN (SELECT `content` FROM `bx_spaces_fans` WHERE `initiator`={profile_id}) AND `tgf`.`content` NOT IN (SELECT `initiator` FROM `bx_spaces_fans` WHERE `content`={profile_id}) AND `tgf`.`mutual`=''1'' WHERE `ts`.`initiator`={profile_id} GROUP BY `id`'
WHERE `c`.`name` = 'by_subscriptions'
  AND `c`.`source` = 'SELECT `tgf`.`content` AS `id`, SUM({points}) AS `value` FROM `sys_profiles_conn_subscriptions` AS `ts` INNER JOIN `sys_profiles` AS `tp` ON `ts`.`content`=`tp`.`id` AND `tp`.`type` IN ({profile_types}) AND `tp`.`status`=''active'' INNER JOIN `bx_spaces_fans` AS `tgf` ON `ts`.`content`=`tgf`.`initiator` AND `tgf`.`content` NOT IN (SELECT `content` FROM `bx_spaces_fans` WHERE `initiator`={profile_id}) AND `tgf`.`mutual`=''1'' WHERE `ts`.`initiator`={profile_id} GROUP BY `id`';

UPDATE `sys_recommendation_criteria` AS `c`
INNER JOIN `sys_objects_recommendation` AS `o` ON `o`.`id` = `c`.`object_id` AND `o`.`name` = 'bx_spaces_fans'
SET `c`.`source` = 'SELECT `tg2`.`content` AS `id`, SUM({points}) AS `value` FROM `bx_spaces_fans` AS `tg1` INNER JOIN `bx_spaces_fans` AS `tm` ON `tg1`.`content`=`tm`.`content` AND `tm`.`initiator`<>{profile_id} AND `tm`.`mutual`=''1'' INNER JOIN `bx_spaces_fans` AS `tg2` ON `tm`.`initiator`=`tg2`.`initiator` AND `tg2`.`mutual`=''1'' AND `tg2`.`content` NOT IN (SELECT `content` FROM `bx_spaces_fans` WHERE `initiator`={profile_id}) AND `tg2`.`content` NOT IN (SELECT `initiator` FROM `bx_spaces_fans` WHERE `content`={profile_id}) WHERE `tg1`.`initiator`={profile_id} AND `tg1`.`mutual`=''1'' GROUP BY `id`'
WHERE `c`.`name` = 'by_fans'
  AND `c`.`source` = 'SELECT `tg2`.`content` AS `id`, SUM({points}) AS `value` FROM `bx_spaces_fans` AS `tg1` INNER JOIN `bx_spaces_fans` AS `tm` ON `tg1`.`content`=`tm`.`content` AND `tm`.`initiator`<>{profile_id} AND `tm`.`mutual`=''1'' INNER JOIN `bx_spaces_fans` AS `tg2` ON `tm`.`initiator`=`tg2`.`initiator` AND `tg2`.`mutual`=''1'' AND `tg2`.`content` NOT IN (SELECT `content` FROM `bx_spaces_fans` WHERE `initiator`={profile_id})  WHERE `tg1`.`initiator`={profile_id} AND `tg1`.`mutual`=''1'' GROUP BY `id`';

UPDATE `sys_recommendation_criteria` AS `c`
INNER JOIN `sys_objects_recommendation` AS `o` ON `o`.`id` = `c`.`object_id` AND `o`.`name` = 'bx_spaces_fans'
SET `c`.`source` = 'SELECT `tp`.`id` AS `id`, {points} AS `value` FROM `bx_spaces_data` AS `tg` INNER JOIN `sys_profiles` AS `tp` ON `tg`.`id`=`tp`.`content_id` AND `tp`.`type`=''bx_spaces'' WHERE `tg`.`featured`<>''0'' AND `tg`.`status`=''active'' AND `tg`.`status_admin`=''active'' AND `tp`.`id` NOT IN (SELECT `content` FROM `bx_spaces_fans` WHERE `initiator`={profile_id}) AND `tp`.`id` NOT IN (SELECT `initiator` FROM `bx_spaces_fans` WHERE `content`={profile_id})'
WHERE `c`.`name` = 'featured'
  AND `c`.`source` = 'SELECT `tp`.`id` AS `id`, {points} AS `value` FROM `bx_spaces_data` AS `tg` INNER JOIN `sys_profiles` AS `tp` ON `tg`.`id`=`tp`.`content_id` AND `tp`.`type`=''bx_spaces'' WHERE `tg`.`featured`<>''0'' AND `tg`.`status`=''active'' AND `tg`.`status_admin`=''active'' AND `tp`.`id` NOT IN (SELECT `content` FROM `bx_spaces_fans` WHERE `initiator`={profile_id})';
