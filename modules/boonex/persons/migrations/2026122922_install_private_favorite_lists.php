<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

// Existing favorites stay in the default list, with their original dates.
BxDolMigrationsHelper::addColumn('bx_persons_favorites_track', 'list_id', "int(11) NOT NULL default '0' AFTER `author_id`");
BxDolMigrationsHelper::addIndex('bx_persons_favorites_track', 'author_list', ['author_id', 'list_id']);
BxDolMigrationsHelper::sql("CREATE TABLE IF NOT EXISTS `bx_persons_favorites_lists` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `author_id` int(11) NOT NULL default '0',
  `date` int(11) NOT NULL default '0',
  `allow_view_favorite_list_to` varchar(16) NOT NULL DEFAULT '2',
  PRIMARY KEY (`id`),
  KEY `author_date` (`author_id`,`date`)
)");
BxDolMigrationsHelper::sql("UPDATE `sys_objects_favorite` SET `table_lists`='bx_persons_favorites_lists' WHERE `name`='bx_persons' AND `table_track`='bx_persons_favorites_track' AND `table_lists`='' AND `class_name`='BxPersonsFavorite' AND `is_public`=0");
