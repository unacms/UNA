-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
-- Only extend populated forms. Empty forms still generate all fields together on first use.
INSERT INTO `sys_search_extended_fields` (`object`, `name`, `type`, `caption`, `info`, `values`, `pass`, `search_type`, `search_value`, `search_operator`, `active`, `order`)
SELECT s.`object`, 'sys_created', 'datepicker', CONCAT('_sys_created_caption_', s.`object`), CONCAT('_sys_created_info_', s.`object`), '', 'Xss', 'datepicker_range', '', 'between', 0, MAX(f.`order`) + 1
FROM `sys_objects_search_extended` s
INNER JOIN `sys_objects_view` v ON v.`name` = s.`module` AND v.`module` = s.`module`
INNER JOIN `information_schema`.`columns` c ON c.`table_schema` = DATABASE() AND c.`table_name` = v.`trigger_table` AND c.`column_name` = 'added' AND c.`data_type` IN ('int', 'bigint')
INNER JOIN `sys_search_extended_fields` f ON f.`object` = s.`object`
WHERE s.`object_content_info` = s.`module`
GROUP BY s.`object`
HAVING SUM(f.`name` = 'sys_created') = 0;

-- Give each form editable language keys without sharing the source caption with Studio.
INSERT IGNORE INTO `sys_localization_keys` (`IDCategory`, `Key`)
SELECT 0, f.`caption` FROM `sys_search_extended_fields` f WHERE f.`name` = 'sys_created' AND f.`caption` = CONCAT('_sys_created_caption_', f.`object`)
UNION ALL
SELECT 0, f.`info` FROM `sys_search_extended_fields` f WHERE f.`name` = 'sys_created' AND f.`info` = CONCAT('_sys_created_info_', f.`object`);

INSERT IGNORE INTO `sys_localization_strings` (`IDKey`, `IDLanguage`, `String`)
SELECT k.`ID`, t.`IDLanguage`, IF(k.`Key` = f.`caption`, t.`String`, '')
FROM `sys_search_extended_fields` f
INNER JOIN `sys_localization_keys` k ON k.`Key` IN (f.`caption`, f.`info`)
INNER JOIN `sys_localization_keys` src ON src.`Key` = '_sys_search_chip_date_created'
INNER JOIN `sys_localization_strings` t ON t.`IDKey` = src.`ID`
WHERE f.`name` = 'sys_created' AND f.`caption` = CONCAT('_sys_created_caption_', f.`object`) AND f.`info` = CONCAT('_sys_created_info_', f.`object`);
