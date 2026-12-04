-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Discussions home: the categories menu block without its title (design box Content + Background + Padding), on the
-- site and in the apps. Only while the block still has the shipped design box, so an operator's choice stays.
UPDATE `sys_pages_blocks` SET `designbox_id`=13 WHERE `object`='bx_forum_home' AND `module`='bx_forum' AND `type`='menu' AND `content`='bx_forum_categories' AND `designbox_id`=11;
