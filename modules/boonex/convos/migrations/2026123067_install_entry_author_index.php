<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 * UNA-Migration-Scope: install
 */

// An operator's composite index beginning with author already supports the limit.
if (!BxDolDb::getInstance()->getOne("SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bx_convos_conversations' AND SEQ_IN_INDEX = 1 AND COLUMN_NAME = 'author' AND INDEX_TYPE = 'BTREE' LIMIT 1"))
    BxDolMigrationsHelper::addIndex('bx_convos_conversations', 'author', ['author']);
