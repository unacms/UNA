-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Email confirmation has no cover, as Sign up and Forgot password: the block's title is the page's one heading.
UPDATE `sys_objects_page` SET `cover` = 0 WHERE `object` = 'sys_confirm_email' AND `cover` = 1;
