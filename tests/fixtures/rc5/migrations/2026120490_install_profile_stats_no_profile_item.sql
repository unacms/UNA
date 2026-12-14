-- UNA-Migration-Scope: install
-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Profile stats: the Profile item is off. The row above the menu (picture, name, membership) links to the same profile.
-- Only a row that still has the shipped value changes. The item stays, so an admin can turn it on in Studio.
UPDATE `sys_menu_items` SET `active` = 0 WHERE `set_name` = 'sys_profile_stats' AND `module` = 'system' AND `name` = 'profile-stats-profile' AND `active` = 1;
