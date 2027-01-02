-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `bx_convos_shared_drafts` (
  `conv_id` int(10) unsigned NOT NULL,
  `revision` int(10) unsigned NOT NULL,
  `body` text NOT NULL,
  PRIMARY KEY (`conv_id`)
);
