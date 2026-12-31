-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `id`, 'bx_antispam_maxmind_log', '_bx_antispam_maxmind_log', '', 'checkbox', '', '', '', 20
FROM `sys_options_categories`
WHERE `name` = 'bx_antispam_ip_table'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_antispam_maxmind_log');
