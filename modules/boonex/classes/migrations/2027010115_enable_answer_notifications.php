<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: enable

// On a later enable, Notifications installs handlers from the Classes service.
$oDb = BxDolDb::getInstance();
if (!$oDb->getOne("SELECT 1 FROM `sys_modules` WHERE `name` = 'bx_notifications' AND `enabled` = 1"))
    return;

$iHandler = (int)$oDb->getOne("SELECT `id` FROM `bx_notifications_handlers` WHERE `alert_unit` = 'bx_classes' AND `alert_action` = 'answer_reviewed' AND `type` = 'insert'");
if (!$iHandler) {
    $oDb->query("INSERT INTO `bx_notifications_handlers` (`group`, `type`, `alert_unit`, `alert_action`, `content`)
        VALUES ('bx_classes_answer_reviewed', 'insert', 'bx_classes', 'answer_reviewed', :data)", [
        'data' => serialize(['module_name' => 'bx_classes', 'module_method' => 'get_notifications_answer_reviewed', 'module_class' => 'Module'])
    ]);
    $iHandler = (int)$oDb->getOne("SELECT `id` FROM `bx_notifications_handlers` WHERE `alert_unit` = 'bx_classes' AND `alert_action` = 'answer_reviewed' AND `type` = 'insert'");
}

foreach (['site', 'email', 'push'] as $sDelivery) {
    $oDb->query("INSERT INTO `bx_notifications_settings` (`group`, `handler_id`, `delivery`, `type`, `title`, `order`)
        SELECT 'content', :handler, :delivery, 'personal', :caption, (SELECT IFNULL(MAX(`order`), 0) + 1 FROM `bx_notifications_settings` WHERE `delivery` = :channel)
        FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `bx_notifications_settings` WHERE `handler_id` = :existing AND `delivery` = :method AND `type` = 'personal')",
        ['handler' => $iHandler, 'delivery' => $sDelivery, 'caption' => '_bx_classes_alert_action_answer_reviewed_personal',
            'channel' => $sDelivery, 'existing' => $iHandler, 'method' => $sDelivery]);
}

$oDb->query("INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
    SELECT 'bx_classes', 'answer_reviewed', h.`id` FROM `sys_alerts_handlers` h
    WHERE h.`name` = 'bx_notifications' AND NOT EXISTS (SELECT 1 FROM `sys_alerts`
        WHERE `unit` = 'bx_classes' AND `action` = 'answer_reviewed' AND `handler_id` = h.`id`)");
