-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

DELETE a FROM `sys_alerts` AS a
INNER JOIN `sys_alerts_handlers` AS h ON h.`id` = a.`handler_id`
WHERE a.`unit` = 'bx_workspaces' AND h.`name` = 'bx_workspaces'
  AND h.`class` = 'BxWorkspacesAlertsResponse' AND h.`file` = 'modules/boonex/workspaces/classes/BxWorkspacesAlertsResponse.php'
  AND a.`action` IN ('timeline_view', 'timeline_post', 'timeline_delete', 'timeline_comment', 'timeline_vote', 'timeline_score', 'timeline_report', 'timeline_repost', 'timeline_pin', 'timeline_promote');
