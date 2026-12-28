-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
ALTER TABLE `bx_albums_favorites_track` ADD INDEX IF NOT EXISTS `author_saved` (`author_id`,`id`);
ALTER TABLE `bx_albums_favorites_media_track` ADD INDEX IF NOT EXISTS `author_saved` (`author_id`,`id`);
