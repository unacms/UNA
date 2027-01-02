-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `service_call`)
SELECT 'sys_account_suspensions', '* * * * *', 'BxDolCronAccountSuspensions', 'inc/classes/BxDolCronAccountSuspensions.php', ''
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_cron_jobs` WHERE `name` = 'sys_account_suspensions');
