-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Only change the complete original list. For ties keep the original insertion order.
UPDATE `sys_form_pre_values` AS `v`
INNER JOIN (
    SELECT `Key` FROM `sys_form_pre_values`
    WHERE `Key` = 'bx_tasks_estimates'
    GROUP BY `Key`
    HAVING COUNT(*) = 7
        AND COUNT(DISTINCT CAST(`Value` AS BINARY)) = 7
        AND MIN(CAST(`Key` AS BINARY) = 'bx_tasks_estimates' AND OCTET_LENGTH(`LKey2`) = 0 AND OCTET_LENGTH(`Data`) = 0) = 1
        AND MIN(CASE CAST(`Value` AS BINARY)
            WHEN '' THEN `Order` = 0 AND CAST(`LKey` AS BINARY) = '_sys_please_select'
            WHEN '2' THEN `Order` = 1 AND CAST(`LKey` AS BINARY) = '_bx_tasks_estimate_2'
            WHEN '4' THEN `Order` = 1 AND CAST(`LKey` AS BINARY) = '_bx_tasks_estimate_4'
            WHEN '8' THEN `Order` = 1 AND CAST(`LKey` AS BINARY) = '_bx_tasks_estimate_8'
            WHEN '16' THEN `Order` = 1 AND CAST(`LKey` AS BINARY) = '_bx_tasks_estimate_16'
            WHEN '32' THEN `Order` = 1 AND CAST(`LKey` AS BINARY) = '_bx_tasks_estimate_32'
            WHEN '64' THEN `Order` = 1 AND CAST(`LKey` AS BINARY) = '_bx_tasks_estimate_64'
            ELSE 0 END) = 1
        AND GROUP_CONCAT(CAST(`Value` AS BINARY) ORDER BY `Order`, `id`) = ',2,4,8,16,32,64'
) AS `original` ON `original`.`Key` = `v`.`Key`
SET `v`.`Order` = 1000 * FIELD(CAST(`v`.`Value` AS BINARY), '', '2', '4', '8', '16', '32', '64')
WHERE `v`.`Key` = 'bx_tasks_estimates';
