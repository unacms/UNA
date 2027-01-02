-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install

INSERT INTO `sys_options` (`category_id`, `name`, `caption`, `value`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT `id`, 'sys_account_connect_news', '_adm_stg_cpt_option_sys_account_connect_news', '', 'list', 'a:3:{s:6:"module";s:6:"system";s:6:"method";s:26:"get_connect_news_providers";s:5:"class";s:18:"BaseServiceAccount";}', '', '', 19
FROM `sys_options_categories`
WHERE `name` = 'account'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'sys_account_connect_news');
