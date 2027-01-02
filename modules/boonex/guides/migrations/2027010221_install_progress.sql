-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `bx_guides_progress` (
  `guide_id` int unsigned NOT NULL,
  `profile_id` int unsigned NOT NULL,
  `revision` int unsigned NOT NULL,
  `percent` tinyint unsigned NOT NULL,
  PRIMARY KEY (`guide_id`, `profile_id`),
  KEY `profile_id` (`profile_id`)
);
