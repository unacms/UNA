-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Discussions: the classic grid draws the discussion lists again. AG Grid gave each discussion a fixed row height, so
-- the rows overlapped, and its rows did not run the votes' and replies' scripts. Only the lists a new site got as 'ag'.
UPDATE `sys_objects_grid` SET `engine` = '' WHERE `object` IN ('bx_forum', 'bx_forum_favorite', 'bx_forum_feature') AND `engine` = 'ag';
