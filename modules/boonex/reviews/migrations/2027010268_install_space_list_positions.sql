-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Only change the complete original list. For ties keep the original insertion order.
UPDATE `sys_form_pre_values` AS `v`
INNER JOIN (
    SELECT `Key` FROM `sys_form_pre_values`
    WHERE `Key` = 'bx_reviews_cats'
    GROUP BY `Key`
    HAVING COUNT(*) = 40
        AND COUNT(DISTINCT CAST(`Value` AS BINARY)) = 40
        AND MIN(CAST(`Key` AS BINARY) = 'bx_reviews_cats' AND OCTET_LENGTH(`LKey2`) = 0 AND OCTET_LENGTH(`Data`) = 0) = 1
        AND MIN(CASE CAST(`Value` AS BINARY)
            WHEN '' THEN `Order` = 0 AND CAST(`LKey` AS BINARY) = '_sys_please_select'
            WHEN '1' THEN `Order` = 1 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Animals'
            WHEN '2' THEN `Order` = 2 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Appliances_and_Electronics'
            WHEN '3' THEN `Order` = 3 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Arts_and_Fine_Arts'
            WHEN '4' THEN `Order` = 4 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Astrology'
            WHEN '5' THEN `Order` = 5 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Auto'
            WHEN '6' THEN `Order` = 6 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Cigarettes_and_Tobacco'
            WHEN '7' THEN `Order` = 7 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Construction_and_Repair'
            WHEN '8' THEN `Order` = 8 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_E_commerce'
            WHEN '9' THEN `Order` = 9 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Education'
            WHEN '10' THEN `Order` = 10 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Entertainment'
            WHEN '11' THEN `Order` = 11 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Equipment'
            WHEN '12' THEN `Order` = 12 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Events'
            WHEN '13' THEN `Order` = 13 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Financial_Services'
            WHEN '14' THEN `Order` = 14 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Food'
            WHEN '15' THEN `Order` = 15 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Furniture_and_Decor'
            WHEN '16' THEN `Order` = 16 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Governmental_Organizations_and_Politics'
            WHEN '17' THEN `Order` = 17 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Health_and_Beauty'
            WHEN '18' THEN `Order` = 18 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Hospitals_Clinics_and_Medical_Centers'
            WHEN '19' THEN `Order` = 19 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Household_Services'
            WHEN '20' THEN `Order` = 20 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Insurance'
            WHEN '21' THEN `Order` = 21 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_IT_Services_and_Solutions'
            WHEN '22' THEN `Order` = 22 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Kids'
            WHEN '23' THEN `Order` = 23 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Liquidators_and_Closeouts'
            WHEN '24' THEN `Order` = 24 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Mechanical_Engineering'
            WHEN '25' THEN `Order` = 25 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Media'
            WHEN '26' THEN `Order` = 26 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Non_Profit_Organizations'
            WHEN '27' THEN `Order` = 26 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_PR_and_Marketing'
            WHEN '28' THEN `Order` = 28 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Professional_Services'
            WHEN '29' THEN `Order` = 29 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Real_Estate'
            WHEN '30' THEN `Order` = 30 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Rentals'
            WHEN '31' THEN `Order` = 31 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Security_and_Protection_Services'
            WHEN '32' THEN `Order` = 32 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Service_Centers_and_Repairs'
            WHEN '33' THEN `Order` = 33 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Sport'
            WHEN '34' THEN `Order` = 34 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Staff'
            WHEN '35' THEN `Order` = 35 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Supermarkets_and_Malls'
            WHEN '36' THEN `Order` = 36 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Transportation_and_Logistics'
            WHEN '37' THEN `Order` = 37 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Travel'
            WHEN '38' THEN `Order` = 38 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Weapons'
            WHEN '39' THEN `Order` = 39 AND CAST(`LKey` AS BINARY) = '_bx_reviews_cat_Miscellaneous'
            ELSE 0 END) = 1
        AND GROUP_CONCAT(CAST(`Value` AS BINARY) ORDER BY `Order`, `id`) = ',1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,36,37,38,39'
) AS `original` ON `original`.`Key` = `v`.`Key`
SET `v`.`Order` = 1000 * FIELD(CAST(`v`.`Value` AS BINARY), '', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '21', '22', '23', '24', '25', '26', '27', '28', '29', '30', '31', '32', '33', '34', '35', '36', '37', '38', '39')
WHERE `v`.`Key` = 'bx_reviews_cats';
