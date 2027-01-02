<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install
BxDolMigrationsHelper::addColumn('sys_menu_items', 'is_divider', "tinyint(4) NOT NULL DEFAULT '0' AFTER `icon_only`");

BxDolDb::getInstance()->query("INSERT IGNORE INTO `sys_grid_actions` (`object`, `type`, `name`, `title`, `icon`, `confirm`, `order`)
VALUES ('sys_studio_nav_items', 'independent', 'add_divider', '_adm_nav_btn_items_gl_divider', '', 0, 3)");
