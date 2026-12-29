<?php defined('BX_DOL') or die('hack attempt');
// UNA-Migration-Min-System-Version: 15.0.0-RC5
// UNA-Migration-Scope: enable

BxDolMigrationsHelper::sql(<<<'SQL'
INSERT INTO sys_alerts (unit, action, handler_id)
SELECT 'system', 'register_payment', h.id FROM sys_alerts_handlers h WHERE h.name = 'bx_market'
AND NOT EXISTS (SELECT 1 FROM sys_alerts a WHERE a.unit = 'system' AND a.action = 'register_payment' AND a.handler_id = h.id);
SQL);

if (BxDolDb::getInstance()->getOne("SELECT 1 FROM sys_modules WHERE name = 'bx_notifications' AND enabled = 1")) {
    BxDolMigrationsHelper::sql(<<<'SQL'
INSERT INTO bx_notifications_handlers (`group`, type, alert_unit, alert_action, content, privacy)
SELECT 'bx_market_product_sold', 'insert', 'bx_market', 'product_sold', 'a:3:{s:11:"module_name";s:9:"bx_market";s:13:"module_method";s:30:"get_notifications_product_sold";s:12:"module_class";s:6:"Module";}', ''
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM bx_notifications_handlers WHERE alert_unit = 'bx_market' AND alert_action = 'product_sold');
INSERT INTO bx_notifications_settings (`group`, handler_id, delivery, type, title, value, active, `order`)
SELECT 'usage', h.id, d.delivery, 'personal', '_bx_market_alert_action_product_sold_personal', 1, 1, (SELECT COALESCE(MAX(`order`), 0) + 1 FROM bx_notifications_settings)
FROM bx_notifications_handlers h CROSS JOIN (SELECT 'site' delivery UNION ALL SELECT 'email' UNION ALL SELECT 'push') d
WHERE h.alert_unit = 'bx_market' AND h.alert_action = 'product_sold'
AND NOT EXISTS (SELECT 1 FROM bx_notifications_settings s WHERE s.handler_id = h.id AND s.delivery = d.delivery AND s.type = 'personal');
INSERT INTO sys_alerts (unit, action, handler_id)
SELECT 'bx_market', 'product_sold', h.id FROM sys_alerts_handlers h WHERE h.name = 'bx_notifications'
AND NOT EXISTS (SELECT 1 FROM sys_alerts a WHERE a.unit = 'bx_market' AND a.action = 'product_sold' AND a.handler_id = h.id);
SQL);
}
