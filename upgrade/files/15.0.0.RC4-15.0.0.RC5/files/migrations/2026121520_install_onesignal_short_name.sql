-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- OneSignal: remove the "Short name" option. It was the subdomain of http sites, which OneSignal Web SDK v16 does not support.
DELETE FROM `sys_options_mixes2options` WHERE `option` = 'sys_push_onesignal_short_name';
DELETE FROM `sys_options` WHERE `name` = 'sys_push_onesignal_short_name';
