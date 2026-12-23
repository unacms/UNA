-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

INSERT INTO `sys_cron_jobs` (`name`, `time`, `class`, `file`, `service_call`)
SELECT 'bx_podcasts_import', '*/5 * * * *', 'BxPodcastsCronImport', 'modules/boonex/podcasts/classes/BxPodcastsCronImport.php', ''
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_cron_jobs` WHERE `name` = 'bx_podcasts_import');
