<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Scope: install
// UNA-Migration-Min-System-Version: 15.0.0-RC4

BxDolMigrationsHelper::addColumn('sys_storage_ghosts', 'form_scope', "char(16) NOT NULL DEFAULT '' AFTER `uploader_id`");
