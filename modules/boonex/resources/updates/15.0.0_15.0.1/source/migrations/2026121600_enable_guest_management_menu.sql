-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Both trigger sets and their copies on enabled profiles and groups.
UPDATE `sys_menu_items`
SET `visible_for_levels` = 2147483646
WHERE `module` = 'bx_resources' AND `name` = 'resources-manage'
  AND `set_name` REGEXP '_view_actions(_all)?$'
  AND `link` = 'page.php?i=resources-manage&profile_id={profile_id}'
  AND `visible_for_levels` = 2147483647;
