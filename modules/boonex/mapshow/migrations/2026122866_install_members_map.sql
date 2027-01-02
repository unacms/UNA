-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

CREATE TABLE IF NOT EXISTS `bx_mapshow_shares` (
  `profile_id` int(10) unsigned NOT NULL,
  `lat` decimal(5,2) NOT NULL,
  `lng` decimal(5,2) NOT NULL,
  `expires` int(10) unsigned NOT NULL,
  PRIMARY KEY (`profile_id`),
  KEY `expires` (`expires`)
);
