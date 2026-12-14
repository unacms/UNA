<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * UNA-Migration-Baseline-Covers: 2026120233_install_sentence_case_member_4
 *
 * 15.0.0-RC4 to 15.0.0-RC5: what the install SQL of the two releases differs in, written by scripts/release/fold.php.
 */

BxDolMigrationsHelper::sql('CREATE TABLE IF NOT EXISTS `bx_media_input_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `input_id` int(10) unsigned NOT NULL,
  `value` varchar(255) NOT NULL,
  `values` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');

BxDolMigrationsHelper::sql(<<<'SQL'
INSERT INTO `sys_objects_uploader` (`object`, `active`, `override_class_name`, `override_class_file`) SELECT 'bx_media_uploader', '1', 'BxMediaUploader', 'modules/boonex/media/classes/BxMediaUploader.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_uploader` WHERE `object` = 'bx_media_uploader');
INSERT INTO `sys_objects_uploader` (`object`, `active`, `override_class_name`, `override_class_file`) SELECT 'bx_media_uploader_attachments', '1', 'BxMediaUploaderAttachments', 'modules/boonex/media/classes/BxMediaUploaderAttachments.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_uploader` WHERE `object` = 'bx_media_uploader_attachments');
INSERT INTO `sys_std_pages` (`index`, `name`, `header`, `caption`, `icon`) SELECT '3', 'bx_media', '_bx_media', '_bx_media', 'bx_media@modules/boonex/media/|std-icon.svg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_std_pages` WHERE `name` = 'bx_media');
INSERT INTO `sys_std_widgets` (`page_id`, `module`, `type`, `url`, `click`, `icon`, `caption`, `cnt_notices`, `cnt_actions`, `featured`) SELECT (SELECT `id` FROM (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'bx_media' ORDER BY `id` LIMIT 1) AS `ref`), 'bx_media', '', '{url_studio}module.php?name=bx_media', '', 'bx_media@modules/boonex/media/|std-icon.svg', '_bx_media', '', 'a:4:{s:6:\"module\";s:6:\"system\";s:6:\"method\";s:11:\"get_actions\";s:6:\"params\";a:0:{}s:5:\"class\";s:18:\"TemplStudioModules\";}', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_std_widgets` WHERE `module` = 'bx_media' AND `type` = '' AND `caption` = '_bx_media');
INSERT INTO `sys_std_pages_widgets` (`page_id`, `widget_id`, `order`) SELECT (SELECT `id` FROM (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'home' ORDER BY `id` LIMIT 1) AS `ref`), (SELECT `id` FROM (SELECT `id` FROM `sys_std_widgets` WHERE `module` = 'bx_media' AND `type` = '' AND `caption` = '_bx_media' ORDER BY `id` LIMIT 1) AS `ref`), '72' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_std_pages_widgets` WHERE `page_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_std_pages` WHERE `name` = 'home' ORDER BY `id` LIMIT 1) AS `ref`) AND `widget_id` = (SELECT `id` FROM (SELECT `id` FROM `sys_std_widgets` WHERE `module` = 'bx_media' AND `type` = '' AND `caption` = '_bx_media' ORDER BY `id` LIMIT 1) AS `ref`));
SQL);


