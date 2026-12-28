-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

UPDATE `sys_options` SET `type` = 'text' WHERE `name` = 'bx_drupal_login_url' AND `type` = 'digit';
