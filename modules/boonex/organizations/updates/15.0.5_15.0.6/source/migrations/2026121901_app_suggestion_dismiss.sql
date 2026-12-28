-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app

-- Keep the action available in Navigation for operators who want to enable it.
UPDATE `sys_menu_items` SET `active_api`=0
WHERE `module`='bx_organizations' AND `set_name`='bx_organizations_snippet_meta'
  AND `name` IN ('ignore-befriend', 'ignore-subscribe') AND `title`='_sys_menu_item_title_sm_ignore' AND `active_api`=1;
