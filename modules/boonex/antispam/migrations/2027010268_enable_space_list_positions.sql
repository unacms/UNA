-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
-- Only change the complete original list. For ties keep the original insertion order.
UPDATE `sys_form_pre_values` AS `v`
INNER JOIN (
    SELECT `Key` FROM `sys_form_pre_values`
    WHERE `Key` = 'bx_antispam_ip_table_actions'
    GROUP BY `Key`
    HAVING COUNT(*) = 2
        AND COUNT(DISTINCT CAST(`Value` AS BINARY)) = 2
        AND MIN(CAST(`Key` AS BINARY) = 'bx_antispam_ip_table_actions' AND OCTET_LENGTH(`LKey2`) = 0 AND OCTET_LENGTH(`Data`) = 0) = 1
        AND MIN(CASE CAST(`Value` AS BINARY)
            WHEN 'allow' THEN `Order` = 0 AND CAST(`LKey` AS BINARY) = '_bx_antispam_ip_allow'
            WHEN 'deny' THEN `Order` = 0 AND CAST(`LKey` AS BINARY) = '_bx_antispam_ip_deny'
            ELSE 0 END) = 1
        AND GROUP_CONCAT(CAST(`Value` AS BINARY) ORDER BY `Order`, `id`) = 'allow,deny'
) AS `original` ON `original`.`Key` = `v`.`Key`
SET `v`.`Order` = 1000 * FIELD(CAST(`v`.`Value` AS BINARY), 'allow', 'deny')
WHERE `v`.`Key` = 'bx_antispam_ip_table_actions';
