<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC4
// UNA-Migration-Scope: install
BxDolMigrationsHelper::addIndex('bx_reputation_events', 'context_date_owner', ['context_id', 'date', 'owner_id', 'points']);
