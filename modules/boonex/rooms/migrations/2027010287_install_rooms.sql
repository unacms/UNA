-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `bx_rooms_listings` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `host` int unsigned NOT NULL,
    `room` varchar(64) NOT NULL,
    `listed` tinyint unsigned NOT NULL DEFAULT 0,
    `expires` int unsigned NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `host` (`host`),
    KEY `expires` (`expires`)
);
