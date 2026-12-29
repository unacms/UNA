-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- UNA-Migration-Baseline-Covers: 2026112077_naming_defects_en 2026112079_english_grammar_en 2026112200_wording_modules_en 2026112581_add_icon 2026112595_search_tab_off 2026120210_install_option_captions_en 2026120232_install_sentence_case_member_3
-- 15.0.0-RC4 to 15.0.0-RC5: what the enable SQL of the two releases differs in, written by scripts/release/fold.php.

UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_create_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_add_media' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_edit_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_delete_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_view_entry' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_view_entry_comments' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_popular' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_top' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_author' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_context' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_home' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_search' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_manage' AND `cover` = '1';
UPDATE `sys_objects_page` SET `cover` = NULL WHERE `object` = 'bx_stories_administration' AND `cover` = '1';
UPDATE `sys_menu_items` SET `order` = '29' WHERE `set_name` = 'sys_site' AND `module` = 'bx_stories' AND `name` = 'stories-home' AND `order` = '28';
UPDATE `sys_menu_items` SET `order` = '25' WHERE `set_name` = 'sys_homepage' AND `module` = 'bx_stories' AND `name` = 'stories-home' AND `order` = '24';
UPDATE `sys_menu_items` SET `order` = '19' WHERE `set_name` = 'sys_add_content_links' AND `module` = 'bx_stories' AND `name` = 'create-story' AND `order` = '18';
UPDATE `sys_menu_items` SET `icon` = 'circle-fading-plus' WHERE `set_name` = 'bx_stories_my' AND `module` = 'bx_stories' AND `name` = 'create-story' AND `icon` = 'plus' AND EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_iconset_default' AND `value` = 'sys_lucide');
UPDATE `sys_menu_items` SET `active` = '0' WHERE `set_name` = 'bx_stories_submenu' AND `module` = 'bx_stories' AND `name` = 'stories-search' AND `active` = '1';
UPDATE `sys_menu_items` SET `order` = '39' WHERE `set_name` = 'sys_profile_stats' AND `module` = 'bx_stories' AND `name` = 'profile-stats-my-stories' AND `order` = '38';
UPDATE `sys_menu_items` SET `order` = '30' WHERE `set_name` = 'sys_account_dashboard_manage_tools' AND `module` = 'bx_stories' AND `name` = 'stories-administration' AND `order` = '29';
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_stories', '_bx_stories', '49', '1', 'BxStoriesSearchResult', 'modules/boonex/stories/classes/BxStoriesSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_stories' AND `Title` = '_bx_stories' AND `Order` = '49' AND `GlobalSearch` = '1' AND `ClassName` = 'BxStoriesSearchResult' AND `ClassPath` = 'modules/boonex/stories/classes/BxStoriesSearchResult.php');
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_stories_cmts', '_bx_stories_cmts', '50', '1', 'BxStoriesCmtsSearchResult', 'modules/boonex/stories/classes/BxStoriesCmtsSearchResult.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_stories_cmts' AND `Title` = '_bx_stories_cmts' AND `Order` = '50' AND `GlobalSearch` = '1' AND `ClassName` = 'BxStoriesCmtsSearchResult' AND `ClassPath` = 'modules/boonex/stories/classes/BxStoriesCmtsSearchResult.php');
INSERT INTO `sys_objects_search` (`ObjectName`, `Title`, `Order`, `GlobalSearch`, `ClassName`, `ClassPath`) SELECT 'bx_stories_media', '_bx_stories_media', '51', '0', 'BxStoriesSearchResultMedia', 'modules/boonex/stories/classes/BxStoriesSearchResultMedia.php' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_search` WHERE `ObjectName` = 'bx_stories_media' AND `Title` = '_bx_stories_media' AND `Order` = '51' AND `GlobalSearch` = '0' AND `ClassName` = 'BxStoriesSearchResultMedia' AND `ClassPath` = 'modules/boonex/stories/classes/BxStoriesSearchResultMedia.php');
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_stories_media' AND `Title` = '_bx_stories_media' AND `Order` = '46' AND `GlobalSearch` = '0' AND `ClassName` = 'BxStoriesSearchResultMedia' AND `ClassPath` = 'modules/boonex/stories/classes/BxStoriesSearchResultMedia.php' LIMIT 1;
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_stories_cmts' AND `Title` = '_bx_stories_cmts' AND `Order` = '45' AND `GlobalSearch` = '1' AND `ClassName` = 'BxStoriesCmtsSearchResult' AND `ClassPath` = 'modules/boonex/stories/classes/BxStoriesCmtsSearchResult.php' LIMIT 1;
DELETE FROM `sys_objects_search` WHERE `ObjectName` = 'bx_stories' AND `Title` = '_bx_stories' AND `Order` = '44' AND `GlobalSearch` = '1' AND `ClassName` = 'BxStoriesSearchResult' AND `ClassPath` = 'modules/boonex/stories/classes/BxStoriesSearchResult.php' LIMIT 1;
