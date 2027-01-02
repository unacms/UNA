-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
CREATE TABLE IF NOT EXISTS `bx_assessments_tests` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `teacher` int unsigned NOT NULL,
    `title` varchar(160) NOT NULL,
    `questions` mediumtext NOT NULL,
    `audience` enum('public','student','course') NOT NULL,
    `target` int unsigned NOT NULL DEFAULT 0,
    `pass_mark` tinyint unsigned NOT NULL,
    `featured` tinyint unsigned NOT NULL DEFAULT 0,
    `closed` tinyint unsigned NOT NULL DEFAULT 0,
    `request_id` char(32) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `publish` (`teacher`, `request_id`),
    KEY `created` (`teacher`, `id`),
    KEY `directory` (`audience`, `closed`, `id`),
    KEY `assigned` (`target`, `id`),
    KEY `featured_tests` (`featured`, `closed`, `id`)
);
CREATE TABLE IF NOT EXISTS `bx_assessments_attempts` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `test` int unsigned NOT NULL,
    `student` int unsigned NOT NULL,
    `answers` mediumtext NOT NULL,
    `scores` text NOT NULL,
    `state` enum('submitted','returned','graded') NOT NULL DEFAULT 'submitted',
    `points` smallint unsigned NOT NULL DEFAULT 0,
    `revision` int unsigned NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `student_test` (`student`, `test`),
    KEY `inbox` (`test`, `id`),
    KEY `ranking` (`test`, `state`, `points`)
);
CREATE TABLE IF NOT EXISTS `bx_assessments_messages` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `attempt` int unsigned NOT NULL,
    `author` int unsigned NOT NULL,
    `message` text NOT NULL,
    `created` int unsigned NOT NULL,
    `request_id` char(32) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `send` (`author`, `request_id`),
    KEY `thread` (`attempt`, `id`)
);
