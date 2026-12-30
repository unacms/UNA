-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

-- Existing Albums registrations only. The module handshake covers either module enabled later.
INSERT INTO `bx_timeline_handlers` (`group`, `type`, `alert_unit`, `alert_action`, `content`)
SELECT 'bx_albums_photo', 'insert', 'bx_albums', 'photo_repost', 'a:6:{s:11:"module_name";s:9:"bx_albums";s:13:"module_method";s:18:"get_timeline_photo";s:12:"module_class";s:6:"Module";s:9:"groupable";i:0;s:8:"group_by";s:0:"";s:11:"repost_only";b:1;}'
WHERE EXISTS (SELECT 1 FROM `bx_timeline_handlers` WHERE `alert_unit`='bx_albums' AND `alert_action`='medias_added')
AND NOT EXISTS (SELECT 1 FROM `bx_timeline_handlers` WHERE `alert_unit`='bx_albums' AND `alert_action`='photo_repost');
