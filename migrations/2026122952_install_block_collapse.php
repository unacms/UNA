<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */

BxDolMigrationsHelper::addColumn('sys_pages_blocks', 'collapse_for_levels', "int(11) NOT NULL DEFAULT '0' AFTER `padding_size`");
BxDolDb::getInstance()->query("CREATE TABLE IF NOT EXISTS `sys_pages_blocks_collapsed` (
  `profile_id` int(11) NOT NULL,
  `block_id` int(11) NOT NULL,
  PRIMARY KEY (`profile_id`, `block_id`),
  KEY `block_id` (`block_id`)
)");
