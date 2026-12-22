-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

UPDATE `sys_objects_page`
SET `url` = 'page.php?i=channels-toplevel'
WHERE `module` = 'bx_channels' AND `object` = 'bx_channels_toplevel'
  AND `uri` = 'channels-toplevel' AND `url` = 'page.php?i=toplevel';
