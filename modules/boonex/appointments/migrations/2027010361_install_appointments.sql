-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `bx_appointments_slots` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `provider` int unsigned NOT NULL,
    `client` int unsigned NOT NULL DEFAULT 0,
    `service` varchar(120) NOT NULL,
    `starts` bigint unsigned NOT NULL,
    `ends` bigint unsigned NOT NULL,
    `zone` varchar(64) NOT NULL,
    `fee` decimal(12,2) unsigned NOT NULL,
    `currency` char(3) NOT NULL,
    `status` enum('open','booked','cancelled') NOT NULL DEFAULT 'open',
    PRIMARY KEY (`id`),
    KEY `available` (`status`, `starts`, `id`),
    KEY `provider_schedule` (`provider`, `starts`, `id`),
    KEY `client_schedule` (`client`, `starts`, `id`)
);
