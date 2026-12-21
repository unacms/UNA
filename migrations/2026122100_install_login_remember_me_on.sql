-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Sign-in form: "Remember me" is on by default, on the site and in the apps. It used to start off on every sign-in.

UPDATE `sys_form_inputs` SET `checked` = 1 WHERE `object` = 'sys_login' AND `name` = 'rememberMe' AND `checked` = 0;
