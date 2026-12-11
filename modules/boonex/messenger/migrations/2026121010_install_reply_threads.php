<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * Reply threads: a message's thread is read by the messages that answer it (`reply`), so they are
 * indexed by conversation and answered message; a conversation may keep replies in their threads
 * only, out of its feed (`hide_replies`). MySQL 5.7 has no ADD COLUMN IF NOT EXISTS, so the helper
 * adds the column and the index only when they are missing.
 */

BxDolMigrationsHelper::addIndex('bx_messenger_jots', 'lot_reply', ['lot_id', 'reply']);
BxDolMigrationsHelper::addColumn('bx_messenger_lots_settings', 'hide_replies', "tinyint(1) NOT NULL DEFAULT '0' AFTER `icon`");
