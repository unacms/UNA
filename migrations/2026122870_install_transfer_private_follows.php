<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Scope: install
 * UNA-Migration-Min-System-Version: 15.0.0-RC5
 *
 * Transfer at core upgrade time, including sites with the optional module disabled.
 * An unmatched legacy marker is not an active subscription. A newer public follow
 * after the module was disabled must not be converted by a stale marker.
 */
$oDb = BxDolDb::getInstance();
$hasTable = static function ($sName) use ($oDb) {
    return $oDb->getOne($oDb->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?", $sName));
};
if (!$hasTable('bx_anon_follow_subscriptions')) {
    return;
}

$oDb->query("INSERT IGNORE INTO `sys_profiles_conn_private_subscriptions` (`initiator`, `content`, `added`)
    SELECT c.`initiator`, c.`content`, c.`added` FROM `bx_anon_follow_subscriptions` a
    INNER JOIN `sys_profiles_conn_subscriptions` c ON c.`initiator` = a.`initiator` AND c.`content` = a.`content` AND c.`added` <= a.`added`");

// Suppress outstanding alerts for the transferred follow only. Already delivered mail cannot be recalled.
if ($hasTable('bx_notifications_events')) {
    $sEvents = " FROM `bx_notifications_events` e
        INNER JOIN `sys_profiles_conn_private_subscriptions` p ON p.`initiator` = e.`author_id` AND p.`content` = e.`object_owner_id`
        INNER JOIN `bx_anon_follow_subscriptions` a ON a.`initiator` = p.`initiator` AND a.`content` = p.`content`";
    $sFilter = " WHERE e.`type` = 'sys_profiles_subscriptions' AND e.`action` = 'connection_added' AND e.`date` BETWEEN p.`added` AND a.`added`";
    if ($hasTable('bx_notifications_queue')) {
        $oDb->query("DELETE q" . $sEvents . " INNER JOIN `bx_notifications_queue` q ON q.`event_id` = e.`id`" . $sFilter);
    }
    $oDb->query("UPDATE `bx_notifications_events` e" .
        " INNER JOIN `sys_profiles_conn_private_subscriptions` p ON p.`initiator` = e.`author_id` AND p.`content` = e.`object_owner_id`" .
        " INNER JOIN `bx_anon_follow_subscriptions` a ON a.`initiator` = p.`initiator` AND a.`content` = p.`content`" .
        " SET e.`active` = 0, e.`processed` = 1" . $sFilter);
}
$oDb->query("DELETE c FROM `sys_profiles_conn_subscriptions` c
    INNER JOIN `sys_profiles_conn_private_subscriptions` p ON p.`initiator` = c.`initiator` AND p.`content` = c.`content` AND p.`added` = c.`added`
    INNER JOIN `bx_anon_follow_subscriptions` a ON a.`initiator` = c.`initiator` AND a.`content` = c.`content` AND c.`added` <= a.`added`");
