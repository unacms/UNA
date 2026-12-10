-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: install
-- Friend suggestions on the members' home page show 5 people a page instead of 3; a block an admin changed is left alone.
UPDATE `sys_pages_blocks` SET `content` = REPLACE(`content`, 's:8:"per_page";i:3;', 's:8:"per_page";i:5;')
WHERE `object` = 'sys_home' AND `module` = 'system' AND `title` = '_sys_page_block_title_recom_friends'
AND `content` = 'a:4:{s:6:"module";s:6:"system";s:6:"method";s:30:"browse_recommendations_friends";s:6:"params";a:2:{i:0;i:0;i:1;a:2:{s:8:"per_page";i:3;s:11:"empty_state";b:1;}}s:5:"class";s:20:"TemplServiceProfiles";}';
