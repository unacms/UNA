-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `bx_threads_posts` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `parent_id` int unsigned DEFAULT NULL,
    `root_id` int unsigned DEFAULT NULL,
    `author` int unsigned NOT NULL,
    `body` text NOT NULL,
    `created` int unsigned NOT NULL,
    `updated` int unsigned NOT NULL,
    `revision` int unsigned NOT NULL DEFAULT 1,
    `deleted` tinyint unsigned NOT NULL DEFAULT 0,
    `request_id` char(32) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `publish` (`request_id`),
    KEY `author` (`author`),
    KEY `children` (`parent_id`, `id`),
    KEY `thread` (`root_id`, `id`)
);
