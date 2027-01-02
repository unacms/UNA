-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_objects_metrics` (`object`, `module`, `title`, `help`, `type`, `class_name`, `class_file`, `order`)
SELECT 'una_orders_created_today', 'bx_payment', '_bx_payment_metric_orders_created_today', 'Order records created today, including unfinished checkouts.', 'gauge', 'BxPaymentMetric', 'modules/boonex/payment/classes/BxPaymentMetric.php', 6
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_metrics` WHERE `object` = 'una_orders_created_today');

INSERT INTO `sys_objects_metrics` (`object`, `module`, `title`, `help`, `type`, `class_name`, `class_file`, `order`)
SELECT 'una_payments_registered_today', 'bx_payment', '_bx_payment_metric_payments_registered_today', 'Positive payments registered today, counted once per order and license.', 'gauge', 'BxPaymentMetric', 'modules/boonex/payment/classes/BxPaymentMetric.php', 7
WHERE NOT EXISTS (SELECT 1 FROM `sys_objects_metrics` WHERE `object` = 'una_payments_registered_today');
