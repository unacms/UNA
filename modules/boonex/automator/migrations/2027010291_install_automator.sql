-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `bx_automator_progress` (
    `rule` varchar(32) NOT NULL,
    `days` int unsigned NOT NULL DEFAULT 0,
    `stamp` int unsigned NOT NULL DEFAULT 0,
    `account` int unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY (`rule`)
);
