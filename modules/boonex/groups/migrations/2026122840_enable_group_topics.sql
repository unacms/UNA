-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_recommendation_criteria` (`object_id`, `name`, `source_type`, `source`, `params`, `weight`, `active`)
SELECT `o`.`id`, 'shared_topics', 'sql', 'SELECT `p`.`id` AS `id`, COUNT(DISTINCT `k`.`keyword`) * {points} AS `value` FROM `bx_groups_meta_keywords` AS `k` INNER JOIN `bx_groups_data` AS `g` ON `g`.`id`=`k`.`object_id` INNER JOIN `sys_profiles` AS `p` ON `p`.`content_id`=`g`.`id` AND `p`.`type`=''bx_groups'' WHERE `k`.`keyword` IN ({profile_topics}) AND `g`.`allow_view_to`={public_visibility} AND `g`.`status`=''active'' AND `g`.`status_admin`=''active'' AND `p`.`status`=''active'' AND `p`.`id`<>{profile_id} AND `g`.`author`<>{profile_id} AND NOT EXISTS (SELECT 1 FROM `bx_groups_fans` WHERE `initiator`={profile_id} AND `content`=`p`.`id`) AND NOT EXISTS (SELECT 1 FROM `bx_groups_fans` WHERE `content`={profile_id} AND `initiator`=`p`.`id`) GROUP BY `p`.`id` ORDER BY {order_by}, MAX(`g`.`members`) DESC, `p`.`id`', 'a:2:{s:6:"points";i:1;s:14:"profile_topics";s:0:"";}', 0.2, 1
FROM `sys_objects_recommendation` AS `o`
WHERE `o`.`name`='bx_groups_fans' AND `o`.`class_name`='BxGroupsRecommendationFans'
AND NOT EXISTS (SELECT 1 FROM `sys_recommendation_criteria` WHERE `object_id`=`o`.`id` AND `name`='shared_topics');
