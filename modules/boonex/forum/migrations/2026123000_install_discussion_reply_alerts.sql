-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

CREATE TABLE IF NOT EXISTS `bx_forum_reply_alerts` (
  `discussion_id` int(11) NOT NULL,
  `profile_id` int(11) NOT NULL,
  `comment_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `slot` int(11) NOT NULL DEFAULT 0,
  `deliver` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`discussion_id`, `profile_id`, `slot`),
  UNIQUE KEY `recipient` (`event_id`, `profile_id`),
  KEY `comment` (`comment_id`),
  KEY `profile` (`profile_id`)
);
