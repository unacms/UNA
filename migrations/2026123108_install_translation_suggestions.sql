-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

-- Pending site translations. The membership action never grants permission to publish.
CREATE TABLE IF NOT EXISTS `sys_translation_suggestions` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `profile_id` int unsigned NOT NULL,
    `key_id` int unsigned NOT NULL,
    `language_id` int unsigned NOT NULL,
    `revision` char(64) NOT NULL,
    `translation` text NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `profile_key_language` (`profile_id`, `key_id`, `language_id`)
);

INSERT INTO `sys_acl_actions` (`Module`, `Name`, `Title`, `Desc`, `Countable`, `DisabledForLevels`)
SELECT 'system', 'suggest site translations', '_sys_acl_action_translate_site', '', 0, 3
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_acl_actions` WHERE `Module`='system' AND `Name`='suggest site translations');

INSERT INTO `sys_objects_page` (`object`, `uri`, `title_system`, `title`, `module`, `cover`, `layout_id`, `submenu`, `visible_for_levels`, `visible_for_levels_editable`, `url`, `meta_description`, `meta_keywords`, `meta_robots`, `cache_lifetime`, `cache_editable`, `deletable`, `override_class_name`, `override_class_file`, `sticky_columns`)
SELECT 'sys_account_translations', 'account-translations', '_sys_translation_title', '_sys_translation_title', 'system', 1, 5, '', 2147483646, 1, 'page.php?i=account-translations', '', '', 'noindex', 0, 0, 0, 'BxTemplPageAccount', '', 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object`='sys_account_translations' OR `uri`='account-translations');

INSERT INTO `sys_pages_blocks` (`object`, `cell_id`, `module`, `title_system`, `title`, `designbox_id`, `tabs`, `async`, `visible_for_levels`, `type`, `content`, `deletable`, `copyable`, `active`, `order`)
SELECT 'sys_account_translations', 1, 'system', '', '_sys_translation_title', 11, 0, 0, 2147483646, 'service', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:20:"account_translations";s:5:"class";s:19:"TemplServiceAccount";}', 0, 0, 1, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `object`='sys_account_translations')
AND EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object`='sys_account_translations' AND `uri`='account-translations');

INSERT INTO `sys_menu_items` (`set_name`, `parent_id`, `module`, `name`, `title_system`, `title`, `link`, `onclick`, `target`, `icon`, `submenu_object`, `visible_for_levels`, `visibility_custom`, `active`, `copyable`, `order`)
SELECT 'sys_account_settings', COALESCE((SELECT `id` FROM `sys_menu_items` WHERE `set_name`='sys_account_settings' AND `name`='account-settings-section-account' LIMIT 1), 0), 'system', 'account-translations', '_sys_translation_title', '_sys_translation_title', 'page.php?i=account-translations', '', '', 'languages', '', 2147483646, 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:24:"can_suggest_translations";s:5:"class";s:19:"TemplServiceAccount";}', 1, 0, 10
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `set_name`='sys_account_settings' AND `name`='account-translations')
AND EXISTS (SELECT 1 FROM `sys_objects_page` WHERE `object`='sys_account_translations' AND `uri`='account-translations');
