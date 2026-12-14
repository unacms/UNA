-- UNA-Migration-Scope: app
-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Profile stats: Connections is on in the apps too, as on the site, so the member's own menu lists the same
-- items on both. Only a row that still has the shipped value changes: an operator's own choice stays.
-- It was modules/system/migrations/2026112460_profile_stats_connections_in_apps before that folder went: a site
-- that ran it there has it in the ledger and is left alone, so a later operator's choice stays too.
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'sys_profile_stats' AND `module` = 'system' AND `name` = 'friend-suggestions' AND `active_api` = 0
    AND NOT EXISTS (SELECT 1 FROM `sys_migrations` WHERE `module` = 'system' AND `id` = '2026112460_profile_stats_connections_in_apps' AND `status` IN ('applied', 'baseline', 'skipped'));
