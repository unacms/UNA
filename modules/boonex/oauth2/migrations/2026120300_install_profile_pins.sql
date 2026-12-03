-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Grants given with "Act only as this profile" on the consent page (BxDolApiV2Auth::isProfilePinned).
CREATE TABLE IF NOT EXISTS `bx_oauth_profile_pins` (
  `client_id` varchar(80) NOT NULL,
  `profile_id` int(10) unsigned NOT NULL,
  `added` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`client_id`, `profile_id`),
  KEY `profile_id` (`profile_id`)
);
