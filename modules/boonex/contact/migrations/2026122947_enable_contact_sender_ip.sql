-- UNA-Migration-Min-System-Version: 15.0.0-RC5
-- UNA-Migration-Scope: enable

INSERT INTO `sys_options` (`name`, `value`, `category_id`, `caption`, `type`, `check`, `check_error`, `extra`, `order`)
SELECT 'bx_contact_include_sender_ip', '', c.`id`, '_bx_contact_option_include_sender_ip', 'checkbox', '', '', '', 30
FROM `sys_options_categories` c INNER JOIN `sys_options_types` t ON c.`type_id` = t.`id`
WHERE t.`name` = 'bx_contact' AND c.`name` = 'bx_contact'
AND NOT EXISTS (SELECT 1 FROM `sys_options` WHERE `name` = 'bx_contact_include_sender_ip');
