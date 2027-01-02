<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

// Older responses can already have Timeline entries. Only new or changed answers are private.
BxDolMigrationsHelper::addColumn('bx_fdb_answers2users', 'private', "tinyint(1) NOT NULL DEFAULT '0' AFTER `answer_id`");
