-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `sys_content_drafts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `token` char(32) NOT NULL,
  `profile_id` int(10) unsigned NOT NULL,
  `module` varchar(64) NOT NULL,
  `display` varchar(128) NOT NULL,
  `context_id` int(11) NOT NULL,
  `expires` int(10) unsigned NOT NULL,
  `claimed` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `expires` (`expires`)
);
