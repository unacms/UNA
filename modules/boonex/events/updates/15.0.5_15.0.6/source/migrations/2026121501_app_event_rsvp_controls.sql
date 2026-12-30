-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- Switch only intact pairs of stock actions. Keep custom visibility and app configuration.
UPDATE `sys_menu_items` AS t
JOIN `sys_menu_items` AS a ON a.`set_name`=t.`set_name` AND a.`module`=t.`module` AND a.`name`='profile-fan-add'
JOIN `sys_menu_items` AS r ON r.`set_name`=t.`set_name` AND r.`module`=t.`module` AND r.`name`='profile-fan-remove'
SET t.`active_api`=1, a.`active_api`=0, r.`active_api`=0
WHERE t.`set_name`='bx_events_view_actions_all' AND t.`module`='bx_events' AND t.`name`='profile-fans'
  AND t.`active`=1 AND a.`active`=0 AND r.`active`=0
  AND t.`active_api`=0 AND a.`active_api`=1 AND r.`active_api`=1
  AND COALESCE(t.`config_api`, '')='' AND COALESCE(a.`config_api`, '')='' AND COALESCE(r.`config_api`, '')='';

UPDATE `sys_menu_items` AS t
JOIN `sys_menu_items` AS a ON a.`set_name`=t.`set_name` AND a.`module`=t.`module` AND a.`name`='profile-subscribe-add'
JOIN `sys_menu_items` AS r ON r.`set_name`=t.`set_name` AND r.`module`=t.`module` AND r.`name`='profile-subscribe-remove'
SET t.`active_api`=1, a.`active_api`=0, r.`active_api`=0
WHERE t.`set_name`='bx_events_view_actions_all' AND t.`module`='bx_events' AND t.`name`='profile-subscriptions'
  AND t.`active`=1 AND a.`active`=0 AND r.`active`=0
  AND t.`active_api`=0 AND a.`active_api`=1 AND r.`active_api`=1
  AND COALESCE(t.`config_api`, '')='' AND COALESCE(a.`config_api`, '')='' AND COALESCE(r.`config_api`, '')='';
