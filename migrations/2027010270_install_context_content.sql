-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

CREATE TABLE IF NOT EXISTS `sys_context_content_settings` (
    `context_profile_id` int unsigned NOT NULL PRIMARY KEY
);

CREATE TABLE IF NOT EXISTS `sys_context_content` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `context_profile_id` int unsigned NOT NULL,
    `module` varchar(64) NOT NULL,
    `content_info_object` varchar(64) NOT NULL,
    `content_id` int unsigned NOT NULL,
    `approved_datetime` int unsigned NOT NULL DEFAULT 0,
    `site_pending` tinyint unsigned NOT NULL DEFAULT 0,
    `kind` enum('entry','update','repost') NOT NULL DEFAULT 'entry',
    PRIMARY KEY (`id`),
    UNIQUE KEY `entry` (`module`, `content_id`),
    KEY `pending` (`context_profile_id`, `approved_datetime`, `id`)
);

INSERT INTO `sys_objects_page` (`object`, `uri`, `title_system`, `title`, `module`, `cover`, `layout_id`, `visible_for_levels`, `url`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`) SELECT 'sys_context_content', 'manage-context-posts', '_sys_context_review_title', '_sys_context_review_title', 'system', 0, 5, 2147483646, 'page.php?i=manage-context-posts', 'noindex', 0, 0, 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object` = 'sys_context_content');
INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`) SELECT 'sys_context_content', 1, 'system', '_sys_context_review_title', '_sys_context_review_title', 11, 2147483646, 'service', 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:15:"context_content";s:6:"params";a:0:{}s:5:"class";s:19:"TemplServiceAccount";}', 0, 0, 1, 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object` = 'sys_context_content');
INSERT INTO `sys_email_templates` (`Module`, `NameSystem`, `Name`, `Subject`, `Body`) SELECT 'system', '_sys_context_review_title', 't_ContextReview', '_sys_context_review_subject', '_sys_context_review_body' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 't_ContextReview');
