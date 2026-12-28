-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable

INSERT INTO `sys_email_templates` (`Module`, `NameSystem`, `Name`, `Subject`, `Body`) SELECT 'bx_payment', '_bx_payment_et_txt_name_subscription_attention', 'bx_payment_subscription_attention', '_bx_payment_et_txt_subject_subscription_attention', '_bx_payment_et_txt_body_subscription_attention' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `sys_email_templates` WHERE `Name` = 'bx_payment_subscription_attention');
