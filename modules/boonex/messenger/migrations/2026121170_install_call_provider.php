<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * Messenger calls: the call service each call went through (bx_messenger_jvc_track.provider: livekit, jitsi). A call
 * of the other service left open (a Jitsi call nobody ended on a site that now calls through LiveKit) is closed when
 * the chat's next call starts, not joined. Older calls keep '' (not known). MySQL 5.7 has no ADD COLUMN IF NOT
 * EXISTS, so the helper adds the column only when it is missing.
 */

BxDolMigrationsHelper::addColumn('bx_messenger_jvc_track', 'provider', "varchar(16) NOT NULL default '' AFTER `joined`");
