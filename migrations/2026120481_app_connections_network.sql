-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: app
-- Connections overview (network) in the apps: the "Overview" item of the section's menu and the page's blocks, each a
-- preview of six with "See all", as on the site: requests and invitations are left out when empty, suggestions say why.
-- Only rows that still have the installed values change.
UPDATE `sys_menu_items` SET `active_api` = 1 WHERE `set_name` = 'sys_con_submenu' AND `module` = 'system' AND `name` = 'network' AND `active_api` = 0;

UPDATE `sys_pages_blocks` SET `active_api` = 1, `config_api` = '{"content_type":"browse_simple","header_more_url":"/friend-requests","view":"row","per_page":6}' WHERE `object` = 'sys_con_network' AND `module` = 'system' AND `title` = '_sys_page_block_title_con_friend_requests' AND `active_api` = 0 AND `config_api` = '';
UPDATE `sys_pages_blocks` SET `active_api` = 1, `config_api` = '{"content_type":"browse_simple","header_more_url":"/context-invitations","per_page":6}' WHERE `object` = 'sys_con_network' AND `module` = 'system' AND `title` = '_sys_page_block_title_invitations' AND `active_api` = 0 AND `config_api` = '';
UPDATE `sys_pages_blocks` SET `active_api` = 1, `config_api` = '{"content_type":"browse_simple","header_more_url":"/friend-suggestions","per_page":6,"empty_state":true}' WHERE `object` = 'sys_con_network' AND `module` = 'system' AND `title` = '_sys_page_block_title_recom_friends' AND `active_api` = 0 AND `config_api` = '';
