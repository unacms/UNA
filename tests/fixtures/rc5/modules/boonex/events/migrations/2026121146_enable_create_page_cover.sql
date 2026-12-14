-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Create event has no cover, as Sign up: the form block's title is the page's one heading, not shown twice.
UPDATE `sys_objects_page` SET `cover` = 0 WHERE `object` = 'bx_events_create_profile' AND `cover` IS NULL;
