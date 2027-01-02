-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

CREATE TABLE IF NOT EXISTS `bx_spaces_parent_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `child_id` int(10) unsigned NOT NULL,
  `parent_pid` int(10) unsigned NOT NULL,
  `previous_pid` int(10) unsigned NOT NULL,
  `sender_pid` int(10) unsigned NOT NULL,
  `created` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `child_id` (`child_id`),
  KEY `parent_pid` (`parent_pid`, `id`)
);
