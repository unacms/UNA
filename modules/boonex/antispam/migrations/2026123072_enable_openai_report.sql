-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable
INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `id`, 'bx_antispam_openai_report', '_bx_antispam_option_openai_report', '', 'checkbox', '', '', '', 60
FROM `sys_options_categories`
WHERE `name` = 'bx_antispam_toxicity_filter'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_antispam_openai_report');
