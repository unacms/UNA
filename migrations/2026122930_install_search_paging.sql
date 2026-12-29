-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: install
INSERT IGNORE INTO `sys_options` (`category_id`, `name`, `caption`, `info`, `value`, `type`, `extra`, `check`, `check_params`, `check_error`, `order`)
SELECT `id`, 'sys_search_ajax_paginate', '_adm_stg_cpt_option_sys_search_ajax_paginate', '', 'on', 'checkbox', '', '', '', '', 111 FROM `sys_options_categories` WHERE `name` = 'sys_search';
