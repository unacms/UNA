-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

CREATE TABLE IF NOT EXISTS `bx_events_profile_calendars` (
  `profile_id` int(10) unsigned NOT NULL,
  `shared` tinyint(1) NOT NULL DEFAULT '0',
  `joined_color` varchar(7) NOT NULL DEFAULT '',
  `group_color` varchar(7) NOT NULL DEFAULT '',
  PRIMARY KEY (`profile_id`)
);
