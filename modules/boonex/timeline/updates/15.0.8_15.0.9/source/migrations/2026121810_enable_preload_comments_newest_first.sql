-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- UNA-Migration-Scope: enable
-- Timeline: "Show preloaded comments newest first" option, right after the number of preloaded comments.
-- sys_options has a unique name, the NOT EXISTS keeps the run harmless anyway.
INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_params`, `check_error`, `extra`, `order`)
SELECT 'bx_timeline_preload_comments_newest_first', '', (SELECT `id` FROM (SELECT `id` FROM `sys_options_categories` WHERE `name` = 'bx_timeline_card' ORDER BY `id` LIMIT 1) AS `ref`), '_bx_timeline_option_preload_comments_newest_first', 'checkbox', '', '', '', '', 21 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_timeline_preload_comments_newest_first')
  AND EXISTS (SELECT 1 FROM `sys_options_categories` WHERE `name` = 'bx_timeline_card');
