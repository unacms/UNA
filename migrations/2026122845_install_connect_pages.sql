-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT c.`id`, o.`name`, o.`caption`, '', o.`type`, '', '', '', o.`order`
FROM `sys_options_categories` AS c
CROSS JOIN (
    SELECT 'sys_connect_join_url' AS `name`, '_adm_stg_cpt_option_sys_connect_join_url' AS `caption`, 'digit' AS `type`, 23 AS `order`
    UNION ALL SELECT 'sys_connect_login_url', '_adm_stg_cpt_option_sys_connect_login_url', 'digit', 24
    UNION ALL SELECT 'sys_connect_return_page', '_adm_stg_cpt_option_sys_connect_return_page', 'checkbox', 25
) AS o
WHERE c.`name`='account' AND NOT EXISTS (SELECT 1 FROM `sys_options` AS existing WHERE existing.`name`=o.`name`);
