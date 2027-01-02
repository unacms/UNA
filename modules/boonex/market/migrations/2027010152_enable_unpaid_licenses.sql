-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
-- Recover the original period before changing the stock reserve. Do not rewrite legacy deadlines.
UPDATE `bx_market_licenses` l JOIN `sys_options` o ON o.`name` = 'bx_market_recurring_reserve'
SET l.`paid_until` = CAST(l.`expired` AS SIGNED) - 86400 * CAST(o.`value` AS SIGNED)
WHERE l.`type` = 'recurring' AND l.`paid_until` = 0 AND l.`expired_notif` = 0
AND o.`value` REGEXP '^[0-9]+$' AND l.`expired` > 86400 * CAST(o.`value` AS SIGNED);

UPDATE `sys_options` SET `value` = '10' WHERE `name` = 'bx_market_recurring_reserve' AND `value` = '4';

INSERT INTO `sys_alerts` (`unit`, `action`, `handler_id`)
SELECT 'system', h.action, r.id FROM `sys_alerts_handlers` r
CROSS JOIN (SELECT 'informer_permament_messages' AS action UNION ALL SELECT 'overdue_subscription' UNION ALL SELECT 'subscription_payment_unpaid') h
WHERE r.name = 'bx_market' AND NOT EXISTS (
    SELECT 1 FROM `sys_alerts` a WHERE a.unit = 'system' AND a.action = h.action AND a.handler_id = r.id
);

INSERT INTO `sys_email_templates` (`Module`, `NameSystem`, `Name`, `Subject`, `Body`)
SELECT 'bx_market', '_bx_market_et_txt_name_unpaid', 'bx_market_unpaid', '_bx_market_et_txt_subject_unpaid', '_bx_market_et_txt_body_unpaid'
WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'bx_market_unpaid');
