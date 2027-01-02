-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

CREATE TABLE IF NOT EXISTS `bx_events_personal_reminders` (
  `fan_id` int(11) NOT NULL,
  `hours` int(10) unsigned NOT NULL,
  `last_start` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`fan_id`)
);
