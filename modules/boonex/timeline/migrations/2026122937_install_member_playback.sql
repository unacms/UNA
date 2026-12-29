-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

CREATE TABLE IF NOT EXISTS `bx_timeline_playback` (
  `account_id` int(10) unsigned NOT NULL,
  `autoplay` varchar(16) NOT NULL,
  PRIMARY KEY (`account_id`)
);
