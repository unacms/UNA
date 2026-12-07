-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Discussions overview (/discussions) in the apps: enables "Overview" in bx_forum_submenu and turns on the overview's
-- four blocks (Featured, My discussions with Created/Commented switcher, Categories, and Recently updated with See all).
-- Only rows that still have the installed values change.
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'bx_forum_submenu' AND `module` = 'bx_forum' AND `name` = 'discussions-overview' AND `active_api` = 0;

UPDATE `sys_pages_blocks` SET `active_api` = 1, `config_api` = '{"content_type":"browse_simple","view":"row","per_page":6}' WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `title` = '_bx_forum_page_block_title_featured_entries' AND `active_api` = 0 AND `config_api` = '';
UPDATE `sys_pages_blocks` SET `active_api` = 1, `config_api` = '{"content_type":"browse_simple","per_page":6}' WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `title` = '_bx_forum_page_block_title_my_discussions' AND `active_api` = 0 AND `config_api` = '';
UPDATE `sys_pages_blocks` SET `active_api` = 1 WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `title` = '_bx_forum_page_block_title_cats' AND `active_api` = 0;
UPDATE `sys_pages_blocks` SET `active_api` = 1, `config_api` = '{"content_type":"browse_simple","header_more_url":"/discussions-home","per_page":6,"empty_state":true}' WHERE `object` = 'bx_forum_overview' AND `module` = 'bx_forum' AND `title` = '_bx_forum_page_block_title_recently_updated_entries' AND `active_api` = 0 AND `config_api` = '';
