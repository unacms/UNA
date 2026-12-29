<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: install

BxDolMigrationsHelper::addIndex('bx_cnl_content', 'channel_entry', ['cnl_id', 'module_name', 'content_id', 'author_id']);
