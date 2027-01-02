-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `bx_traveler_trips` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `organizer` int unsigned NOT NULL,
    `title` varchar(160) NOT NULL,
    `route` text NOT NULL,
    `story` text NOT NULL,
    `published` tinyint unsigned NOT NULL DEFAULT 0,
    `revision` int unsigned NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `organizer` (`organizer`, `id`),
    KEY `published` (`published`, `id`)
);

CREATE TABLE IF NOT EXISTS `bx_traveler_companions` (
    `trip_id` int unsigned NOT NULL,
    `profile_id` int unsigned NOT NULL,
    `joined` tinyint unsigned NOT NULL DEFAULT 0,
    `note` text NOT NULL,
    PRIMARY KEY (`trip_id`, `profile_id`),
    KEY `profile` (`profile_id`, `joined`, `trip_id`)
);
