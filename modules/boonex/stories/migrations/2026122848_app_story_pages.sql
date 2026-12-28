-- UNA-Migration-Scope: app
-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- Do not replace an existing selection of app blocks or navigation items.
SET @bx_stories_setup = NOT EXISTS (SELECT 1 FROM `sys_pages_blocks` WHERE `module`='bx_stories' AND `active_api`=1);
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `module`='bx_stories' AND `object`='bx_stories_home' AND `title` IN ('_bx_stories_page_block_title_recent_entries') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `module`='bx_stories' AND `object`='bx_stories_popular' AND `title` IN ('_bx_stories_page_block_title_popular_entries') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `module`='bx_stories' AND `object`='bx_stories_top' AND `title` IN ('_bx_stories_page_block_title_top_entries') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `module`='bx_stories' AND `object`='bx_stories_author' AND `title` IN ('_bx_stories_page_block_title_entries_of_author', '_bx_stories_page_block_title_entries_in_context') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `module`='bx_stories' AND `object`='bx_stories_context' AND `title` IN ('_bx_stories_page_block_title_entries_in_context') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `module`='bx_stories' AND `object`='bx_stories_view_entry' AND `title` IN ('_bx_stories_page_block_title_entry_text', '_bx_stories_page_block_title_entry_attachments', '_bx_stories_page_block_title_entry_comments', '_bx_stories_page_block_title_entry_author', '_bx_stories_page_block_title_entry_info', '_bx_stories_page_block_title_entry_all_actions', '_bx_stories_page_block_title_entry_context') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `module`='bx_stories' AND `object`='bx_stories_create_entry' AND `title` IN ('_bx_stories_page_block_title_create_entry') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `module`='bx_stories' AND `object`='bx_stories_edit_entry' AND `title` IN ('_bx_stories_page_block_title_edit_entry') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_pages_blocks` SET `active_api`=1 WHERE `module`='bx_stories' AND `object`='bx_stories_delete_entry' AND `title` IN ('_bx_stories_page_block_title_delete_entry') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;

SET @bx_stories_setup = NOT EXISTS (SELECT 1 FROM `sys_menu_items` WHERE `module`='bx_stories' AND `active_api`=1);
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `module`='bx_stories' AND `set_name`='sys_profile_stats' AND `name` IN ('profile-stats-my-stories') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `module`='bx_stories' AND `set_name`='sys_site' AND `name` IN ('stories-home') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `module`='bx_stories' AND `set_name`='sys_homepage' AND `name` IN ('stories-home') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `module`='bx_stories' AND `set_name`='sys_add_content_links' AND `name` IN ('create-story') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `module`='bx_stories' AND `set_name`='bx_stories_submenu' AND `name` IN ('stories-home', 'stories-popular', 'stories-top') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `module`='bx_stories' AND `set_name`='bx_stories_view' AND `name` IN ('edit-story', 'delete-story') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `module`='bx_stories' AND `set_name`='bx_stories_view_actions' AND `name` IN ('edit-story', 'delete-story', 'view', 'reaction', 'report') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
UPDATE `sys_menu_items` SET `active_api`=1 WHERE `module`='bx_stories' AND `set_name`='bx_stories_snippet_meta' AND `name` IN ('date', 'author') AND `active`=1 AND `active_api`=0 AND @bx_stories_setup=1;
