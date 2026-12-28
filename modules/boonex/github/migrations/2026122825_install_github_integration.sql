-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install

UPDATE `sys_std_widgets` SET `type`='integrations'
WHERE `module`='bx_github' AND `type`='' AND `url`='{url_studio}module.php?name=bx_github';
