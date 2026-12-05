-- UNA-Migration-Scope: install
-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Friend suggestions: exclude pending friend requests in both directions (outgoing and incoming) from sys_friends SQL criteria.

UPDATE `sys_recommendation_criteria` AS `c`
INNER JOIN `sys_objects_recommendation` AS `o` ON `o`.`id` = `c`.`object_id` AND `o`.`name` = 'sys_friends'
SET `c`.`source` = 'SELECT `tff`.`initiator` AS `id`, SUM({points}) AS `value` FROM `sys_profiles_conn_friends` AS `tf` INNER JOIN `sys_profiles_conn_friends` AS `tff` ON `tf`.`content`=`tff`.`content` AND `tff`.`initiator`<>{profile_id} AND `tff`.`initiator` NOT IN (SELECT `content` FROM `sys_profiles_conn_friends` WHERE `initiator`={profile_id}) AND `tff`.`initiator` NOT IN (SELECT `initiator` FROM `sys_profiles_conn_friends` WHERE `content`={profile_id}) AND `tff`.`mutual`=''1'' WHERE `tf`.`initiator`={profile_id} AND `tf`.`mutual`=''1'' GROUP BY `id`'
WHERE `c`.`name` = 'mutual_friends'
  AND `c`.`source` = 'SELECT `tff`.`initiator` AS `id`, SUM({points}) AS `value` FROM `sys_profiles_conn_friends` AS `tf` INNER JOIN `sys_profiles_conn_friends` AS `tff` ON `tf`.`content`=`tff`.`content` AND `tff`.`initiator`<>{profile_id} AND `tff`.`initiator` NOT IN (SELECT `content` FROM `sys_profiles_conn_friends` WHERE `initiator`={profile_id} AND `mutual`=''1'') AND `tff`.`mutual`=''1'' WHERE `tf`.`initiator`={profile_id} AND `tf`.`mutual`=''1'' GROUP BY `id`';

UPDATE `sys_recommendation_criteria` AS `c`
INNER JOIN `sys_objects_recommendation` AS `o` ON `o`.`id` = `c`.`object_id` AND `o`.`name` = 'sys_friends'
SET `c`.`source` = 'SELECT `tp`.`id` AS `id`, {points} AS `value` FROM `sys_profiles` AS `tp` INNER JOIN `sys_accounts` AS `ta` ON `tp`.`account_id`=`ta`.`id` LEFT JOIN `sys_sessions` AS `ts` ON `tp`.`account_id`=`ts`.`user_id` WHERE `tp`.`id`<>{profile_id} AND `tp`.`id` NOT IN (SELECT `content` FROM `sys_profiles_conn_friends` WHERE `initiator`={profile_id}) AND `tp`.`id` NOT IN (SELECT `initiator` FROM `sys_profiles_conn_friends` WHERE `content`={profile_id}) AND `tp`.`type` IN (''bx_persons'', ''bx_organizations'') ORDER BY `ts`.`date` DESC, `ta`.`logged` DESC, {order_by}'
WHERE `c`.`name` = 'last_active'
  AND `c`.`source` = 'SELECT `tp`.`id` AS `id`, {points} AS `value` FROM `sys_profiles` AS `tp` INNER JOIN `sys_accounts` AS `ta` ON `tp`.`account_id`=`ta`.`id` LEFT JOIN `sys_sessions` AS `ts` ON `tp`.`account_id`=`ts`.`user_id` WHERE `tp`.`id`<>{profile_id} AND `tp`.`id` NOT IN (SELECT `content` FROM `sys_profiles_conn_friends` WHERE `initiator`={profile_id} AND `mutual`=''1'') AND `tp`.`type` IN (''bx_persons'', ''bx_organizations'') ORDER BY `ts`.`date` DESC, `ta`.`logged` DESC, {order_by}';
