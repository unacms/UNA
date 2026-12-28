-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026111206_empty_title_en 2026111207_empty_title_ru 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112200_wording_modules_en 2026112630_administration_grid_context 2026112631_administration_grid_context_en 2026120210_install_option_captions_en 2026120232_install_sentence_case_member_3
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_resources_create_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_resources_edit_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_resources_delete_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_resources_view_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_resources_view_entry_comments' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_resources_author' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_resources_context' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_resources_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_resources_administration' AND `cover` = '1';
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_resources', '_bx_resources', '39', '1', 'BxResourcesSearchResult', 'modules/boonex/resources/classes/BxResourcesSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_resources' AND `Title` = '_bx_resources' AND `Order` = '39' AND `GlobalSearch` = '1' AND `ClassName` = 'BxResourcesSearchResult' AND `ClassPath` = 'modules/boonex/resources/classes/BxResourcesSearchResult.php');
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_resources_cmts', '_bx_resources_cmts', '40', '1', 'BxResourcesCmtsSearchResult', 'modules/boonex/resources/classes/BxResourcesCmtsSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_resources_cmts' AND `Title` = '_bx_resources_cmts' AND `Order` = '40' AND `GlobalSearch` = '1' AND `ClassName` = 'BxResourcesCmtsSearchResult' AND `ClassPath` = 'modules/boonex/resources/classes/BxResourcesCmtsSearchResult.php');
UPDATE `sys_objects_grid` SET `source` = 'SELECT `te`.*, `tp`.`id` AS `context_pid`, `tp`.`type` AS `context_module`, `tp`.`content_id` AS `context_cid` FROM `bx_resources_entries` AS `te` INNER JOIN `sys_profiles` AS `tp` ON ABS(`te`.`allow_view_to`)=`tp`.`id`  WHERE 1 ' WHERE `object` = 'bx_resources_administration' AND `source` = 'SELECT * FROM `bx_resources_entries` WHERE 1 ';
UPDATE `sys_objects_grid` SET `filter_fields` = 'te`.`title,te`.`text' WHERE `object` = 'bx_resources_administration' AND `filter_fields` = 'title,text';
UPDATE `sys_grid_fields` SET `width` = '20%' WHERE `object` = 'bx_resources_administration' AND `name` = 'title' AND `width` = '35%';
UPDATE `sys_grid_fields` SET `order` = '6' WHERE `object` = 'bx_resources_administration' AND `name` = 'title' AND `order` = '4';
UPDATE `sys_grid_fields` SET `width` = '5%' WHERE `object` = 'bx_resources_administration' AND `name` = 'added' AND `width` = '10%';
UPDATE `sys_grid_fields` SET `order` = '6' WHERE `object` = 'bx_resources_administration' AND `name` = 'added' AND `order` = '5';
UPDATE `sys_grid_fields` SET `width` = '15%' WHERE `object` = 'bx_resources_administration' AND `name` = 'author' AND `width` = '20%';
UPDATE `sys_grid_fields` SET `order` = '8' WHERE `object` = 'bx_resources_administration' AND `name` = 'author' AND `order` = '6';
UPDATE `sys_grid_fields` SET `order` = '9' WHERE `object` = 'bx_resources_administration' AND `name` = 'actions' AND `order` = '7';
INSERT INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `translatable`, `chars_limit`, `params`, `hidden_on`, `order`) SELECT 'bx_resources_administration', 'context_module', '_bx_resources_grid_column_title_adm_context_module', '5%', '0', '0', '', '', '4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_fields` WHERE `object` = 'bx_resources_administration' AND `name` = 'context_module');
INSERT INTO `sys_grid_fields` (`object`, `name`, `title`, `width`, `translatable`, `chars_limit`, `params`, `hidden_on`, `order`) SELECT 'bx_resources_administration', 'context_cid', '_bx_resources_grid_column_title_adm_context_cid', '20%', '0', '0', '', '', '5' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_grid_fields` WHERE `object` = 'bx_resources_administration' AND `name` = 'context_cid');
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_resources_cmts' AND `Title` = '_bx_resources_cmts' AND `Order` = '35' AND `GlobalSearch` = '1' AND `ClassName` = 'BxResourcesCmtsSearchResult' AND `ClassPath` = 'modules/boonex/resources/classes/BxResourcesCmtsSearchResult.php' LIMIT 1;
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_resources' AND `Title` = '_bx_resources' AND `Order` = '34' AND `GlobalSearch` = '1' AND `ClassName` = 'BxResourcesSearchResult' AND `ClassPath` = 'modules/boonex/resources/classes/BxResourcesSearchResult.php' LIMIT 1;
