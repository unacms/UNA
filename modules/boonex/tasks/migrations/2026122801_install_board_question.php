<?php defined('BX_DOL') or die('hack attempt');
/**
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 *
 * The comment whose answer a task waits for (0: none).
 */

BxDolMigrationsHelper::addColumn('bx_tasks_tasks', 'question', "int(11) NOT NULL DEFAULT 0 AFTER `lease_until`");
