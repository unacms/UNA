<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install
BxDolMigrationsHelper::addColumn('bx_notifications_read', 'cleared_id', "int(11) NOT NULL DEFAULT '0' AFTER `event_id`");
