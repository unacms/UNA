<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 * Notifications: email and push digests. The member's frequency of emails and of push notifications (bx_notifications_digest), the time a digest
 * item is sent at (bx_notifications_aggregator.send_at) and important email notifications, which skip the digest.
 */

$oDb = BxDolDb::getInstance();

$oDb->query("CREATE TABLE IF NOT EXISTS `bx_notifications_digest` (
  `profile_id` int(11) NOT NULL default '0',
  `delivery` varchar(16) NOT NULL default 'email',
  `frequency` varchar(16) NOT NULL default '',
  `daily_hour` tinyint(4) NOT NULL default '-1',
  `last_sent` int(11) NOT NULL default '0',
  PRIMARY KEY (`profile_id`, `delivery`)
)");

BxDolMigrationsHelper::addColumn('bx_notifications_aggregator', 'send_at', "int(11) NOT NULL default '0'");
BxDolMigrationsHelper::addIndex('bx_notifications_aggregator', 'send_at', ['send_at']);

if(BxDolMigrationsHelper::addColumn('bx_notifications_settings', 'important', "tinyint(4) NOT NULL default '0'"))
    $oDb->query("UPDATE `bx_notifications_settings` SET `important`=1 WHERE `delivery`='email' AND (`group` IN ('action_required', 'invite') OR (`group`='join' AND `type`='personal'))");
