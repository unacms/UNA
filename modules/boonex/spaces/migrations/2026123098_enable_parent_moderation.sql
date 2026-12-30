-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `info`, `type`, `extra`, `check`, `check_error`, `order`)
SELECT 'bx_spaces_parent_moderation', '', c.`id`, '_bx_spaces_option_parent_moderation', '', 'checkbox', '', '', '', 41
FROM `sys_options_categories` c
JOIN `sys_options_types` t ON t.`id` = c.`type_id`
WHERE t.`name` = 'bx_spaces' AND c.`name` = 'bx_spaces'
  AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_spaces_parent_moderation');
