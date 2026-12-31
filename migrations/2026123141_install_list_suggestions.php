<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

BxDolMigrationsHelper::addColumn('sys_form_pre_lists', 'allow_suggestions', "tinyint(4) unsigned NOT NULL DEFAULT '0' AFTER `extendable`");
BxDolDb::getInstance()->query("CREATE TABLE IF NOT EXISTS `sys_form_pre_suggestions` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `list_id` int(11) NOT NULL,
  `profile_id` int(11) unsigned NOT NULL,
  `label` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `profile_list` (`profile_id`, `list_id`),
  UNIQUE KEY `list_label` (`list_id`, `label`)
)");
