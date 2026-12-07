-- UNA-Migration-Scope: app
-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Profile stats: the Profile item is off in the apps too, as on the site. The row above the menu links to the same
-- profile. Only a row that still has the shipped value changes.
UPDATE `sys_menu_items` SET `active_api` = 0 WHERE `set_name` = 'sys_profile_stats' AND `module` = 'system' AND `name` = 'profile-stats-profile' AND `active_api` = 1;
