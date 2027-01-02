-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `bx_messenger_context_roles` (
    `profile_id` int(11) unsigned NOT NULL,
    `module` varchar(50) NOT NULL,
    `role` int(11) unsigned NOT NULL,
    `url` varchar(255) NOT NULL,
    KEY `url` (`url`(120)),
    PRIMARY KEY (`profile_id`),
    KEY `module` (`module`)
);
