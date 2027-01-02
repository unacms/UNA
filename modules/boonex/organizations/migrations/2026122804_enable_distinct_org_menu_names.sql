-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

-- In-place Studio editing looks up a row by set and name. Preserve IDs and operator settings.
UPDATE `sys_menu_items` AS item
JOIN (
    SELECT 'sys_account_notifications' AS set_name, 'notifications-friend-requests' AS old_name, 'notifications-org-friend-requests' AS new_name, '_bx_orgs_menu_item_title_system_friends' AS title_key
    UNION ALL
    SELECT 'sys_account_notifications', 'notifications-relation-requests', 'notifications-org-relation-requests', '_bx_orgs_menu_item_title_system_relations'
    UNION ALL
    SELECT 'sys_profile_stats', 'profile-stats-friend-requests', 'profile-stats-org-friend-requests', '_bx_orgs_menu_item_title_system_friend_requests'
    UNION ALL
    SELECT 'sys_profile_stats', 'profile-stats-subscriptions', 'profile-stats-org-subscriptions', '_bx_orgs_menu_item_title_system_subscriptions'
    UNION ALL
    SELECT 'sys_profile_stats', 'profile-stats-subscribed-me', 'profile-stats-org-subscribed-me', '_bx_orgs_menu_item_title_system_subscribed_me'
    UNION ALL
    SELECT 'sys_profile_stats', 'profile-stats-relations', 'profile-stats-org-relations', '_bx_orgs_menu_item_title_system_relations'
    UNION ALL
    SELECT 'sys_profile_stats', 'profile-stats-related-me', 'profile-stats-org-related-me', '_bx_orgs_menu_item_title_system_related_me'
) AS names ON names.set_name = item.set_name AND names.old_name = item.name AND names.title_key = item.title_system
LEFT JOIN `sys_menu_items` AS occupied ON occupied.set_name = item.set_name AND occupied.name = names.new_name
SET item.name = names.new_name
WHERE item.module = 'bx_organizations' AND occupied.id IS NULL;

-- Redirect the stock live counter only if its matching menu row was renamed.
UPDATE `sys_objects_live_updates` AS live
JOIN `sys_menu_items` AS item ON item.set_name = 'sys_account_notifications'
    AND item.module = 'bx_organizations' AND item.name = 'notifications-org-friend-requests'
    AND item.title_system = '_bx_orgs_menu_item_title_system_friends'
SET live.service_call = REPLACE(live.service_call,
    's:9:"menu_item";s:29:"notifications-friend-requests";',
    's:9:"menu_item";s:33:"notifications-org-friend-requests";')
WHERE live.name = 'bx_organizations_friend_requests'
    AND live.service_call LIKE '%s:29:"notifications-friend-requests";%';
