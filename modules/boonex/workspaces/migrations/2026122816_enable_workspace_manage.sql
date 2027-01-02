-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

UPDATE `sys_pages_blocks`
SET `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:12:"manage_tools";}'
WHERE `module` = 'bx_workspaces' AND `object` = 'bx_workspaces_manage' AND `type` = 'service'
    AND `content` = 'a:2:{s:6:"module";s:13:"bx_workspaces";s:6:"method";s:12:"manage_tools";}}';
