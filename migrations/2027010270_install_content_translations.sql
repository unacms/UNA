-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `sys_content_translations` (
    `module_id` int unsigned NOT NULL,
    `content_id` int unsigned NOT NULL,
    `language_id` int unsigned NOT NULL,
    `field` varchar(80) NOT NULL,
    `source_hash` char(64) NOT NULL,
    `translation` mediumtext NOT NULL,
    PRIMARY KEY (`module_id`, `content_id`, `language_id`, `field`)
);
