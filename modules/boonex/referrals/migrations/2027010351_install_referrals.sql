-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `bx_referrals_entries` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `group_id` int unsigned NOT NULL,
    `sender` int unsigned NOT NULL,
    `recipient` int unsigned NOT NULL,
    `title` varchar(160) NOT NULL,
    `details` text NOT NULL,
    `status` varchar(16) NOT NULL DEFAULT 'sent',
    `created` int unsigned NOT NULL,
    `updated` int unsigned NOT NULL,
    `request_id` char(32) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `request` (`sender`, `request_id`),
    KEY `inbox` (`group_id`, `recipient`, `id`),
    KEY `sent` (`group_id`, `sender`, `id`),
    KEY `recipient` (`recipient`),
    KEY `totals` (`group_id`, `status`)
);
